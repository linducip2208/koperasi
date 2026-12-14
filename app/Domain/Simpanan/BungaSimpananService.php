<?php

namespace App\Domain\Simpanan;

use App\Domain\Akuntansi\JurnalService;
use App\Domain\Numbering\NumberingService;
use App\Models\Coa;
use App\Models\ProdukSimpanan;
use App\Models\Simpanan;
use App\Models\SimpananTransaksi;
use App\Services\PajakService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * BungaSimpananService — posting bunga simpanan konvensional.
 *
 * Aturan penting:
 * - HANYA produk dengan akad_type = konvensional. Produk wadiah/mudharabah
 *   tidak boleh menerima bunga (riba) — bagi hasil diurus BagiHasilService.
 * - Selalu membuat jurnal: Debit Beban Bunga, Kredit Simpanan (neto),
 *   Kredit Hutang Pajak (PPh final 4(2) bila melewati threshold).
 * - Idempotent per periode via idempotency_key.
 */
class BungaSimpananService
{
    /** @return array{posted:int, skipped:int, bruto:int, pph:int, neto:int} */
    public static function post(string $periode = 'bulanan', ?Carbon $acuan = null): array
    {
        if (! in_array($periode, ['harian', 'bulanan'], true)) {
            throw new InvalidArgumentException('Periode harus harian atau bulanan.');
        }

        $acuan ??= now();

        [$mulai, $selesai] = self::rentang($periode, $acuan);
        $hari = (int) $mulai->diffInDays($selesai) + 1;

        $produkList = ProdukSimpanan::query()
            ->where('aktif', true)
            ->where('akad_type', 'konvensional')
            ->where('bunga_persen_tahun', '>', 0)
            ->get();

        $hasil = ['posted' => 0, 'skipped' => 0, 'bruto' => 0, 'pph' => 0, 'neto' => 0];

        foreach ($produkList as $produk) {
            $simpananList = Simpanan::query()
                ->where('produk_id', $produk->id)
                ->where('status', 'aktif')
                ->where('saldo', '>', 0)
                ->get();

            foreach ($simpananList as $simpanan) {
                $key = "bunga:{$periode}:{$mulai->toDateString()}:{$simpanan->id}";

                if (SimpananTransaksi::where('idempotency_key', $key)->exists()) {
                    $hasil['skipped']++;

                    continue;
                }

                $dasar = self::saldoDasar($simpanan, $produk, $mulai, $selesai, $periode);

                if ($dasar <= 0) {
                    $hasil['skipped']++;

                    continue;
                }

                $bruto = (int) round($dasar * ((float) $produk->bunga_persen_tahun / 100) * $hari / 365);

                if ($bruto <= 0) {
                    $hasil['skipped']++;

                    continue;
                }

                // PPh final 4(2) hanya relevan pada posting bulanan (threshold bulanan).
                $pph = $periode === 'bulanan' ? PajakService::hitungPphBungaSimpanan($bruto) : 0;
                $neto = $bruto - $pph;

                $tercatat = DB::transaction(function () use ($simpanan, $produk, $bruto, $pph, $neto, $key, $mulai, $selesai, $periode) {
                    $simpanan = Simpanan::whereKey($simpanan->id)->lockForUpdate()->firstOrFail();
                    $saldoAwal = $simpanan->saldo;

                    $trx = SimpananTransaksi::create([
                        'tenant_id' => $simpanan->tenant_id,
                        'simpanan_id' => $simpanan->id,
                        'nomor' => NumberingService::next('simpanan_trx', 'STR-', '{prefix}{ymd}-{seq:5}'),
                        'idempotency_key' => $key,
                        'tanggal' => $selesai->toDateString(),
                        'jenis' => 'bunga',
                        'jumlah' => $bruto,
                        'saldo_sebelum' => $saldoAwal,
                        'saldo_sesudah' => $saldoAwal + $bruto,
                        'metode_bayar' => 'internal',
                        'keterangan' => "Bunga {$periode} {$mulai->format('Y-m')} ({$produk->bunga_persen_tahun}% p.a.)",
                        'user_id' => auth()->id(),
                    ]);

                    $simpanan->update(['saldo' => $saldoAwal + $neto]);

                    $coaBeban = self::coa($produk->coa_bunga_id, '5.1.2', 'Beban Bunga Simpanan');
                    $coaSimpanan = self::coa($produk->coa_simpanan_id, '2.2.1.01', 'Simpanan Anggota');

                    $lines = [
                        ['coa_id' => $coaBeban->id, 'debit' => $bruto, 'kredit' => 0, 'keterangan' => 'Beban bunga simpanan'],
                        ['coa_id' => $coaSimpanan->id, 'debit' => 0, 'kredit' => $neto, 'keterangan' => 'Bunga masuk simpanan (neto)'],
                    ];

                    if ($pph > 0) {
                        $coaPajak = self::coa(null, '2.1.1.02', 'Hutang Pajak');
                        $lines[] = ['coa_id' => $coaPajak->id, 'debit' => 0, 'kredit' => $pph, 'keterangan' => 'PPh final 4(2) bunga simpanan'];
                    }

                    $jurnal = JurnalService::create(
                        "Bunga simpanan {$simpanan->nomor_rekening} {$mulai->format('Y-m')}",
                        $lines,
                        [
                            'referensi_type' => SimpananTransaksi::class,
                            'referensi_id' => $trx->id,
                            'tanggal' => $selesai->toDateString(),
                        ]
                    );

                    $trx->update(['jurnal_id' => $jurnal->id]);

                    if ($pph > 0) {
                        $pajakTrx = SimpananTransaksi::create([
                            'tenant_id' => $simpanan->tenant_id,
                            'simpanan_id' => $simpanan->id,
                            'nomor' => NumberingService::next('simpanan_trx', 'STR-', '{prefix}{ymd}-{seq:5}'),
                            'idempotency_key' => $key.':pph',
                            'tanggal' => $selesai->toDateString(),
                            'jenis' => 'pajak',
                            'jumlah' => $pph,
                            'saldo_sebelum' => $saldoAwal + $bruto,
                            'saldo_sesudah' => $saldoAwal + $neto,
                            'metode_bayar' => 'pajak',
                            'keterangan' => 'Potongan PPh final 4(2) bunga simpanan',
                            'user_id' => auth()->id(),
                        ]);

                        $pajakTrx->update(['jurnal_id' => $jurnal->id]);
                    }

                    return $bruto;
                });

                $hasil['posted']++;
                $hasil['bruto'] += $tercatat;
                $hasil['pph'] += $pph;
                $hasil['neto'] += $neto;
            }
        }

        return $hasil;
    }

    /** @return array{0:Carbon,1:Carbon} */
    private static function rentang(string $periode, Carbon $acuan): array
    {
        if ($periode === 'harian') {
            $hari = $acuan->copy()->startOfDay();

            return [$hari, $hari->copy()->endOfDay()];
        }

        $mulai = $acuan->copy()->startOfMonth();
        $selesai = $acuan->copy()->endOfMonth();
        $hariIni = now()->endOfDay();

        // Periode berjalan belum selesai: hitung sampai hari ini saja.
        if ($selesai->greaterThan($hariIni)) {
            $selesai = $hariIni;
        }

        return [$mulai, $selesai];
    }

    private static function saldoDasar(Simpanan $simpanan, ProdukSimpanan $produk, Carbon $mulai, Carbon $selesai, string $periode): int
    {
        if ($periode === 'harian') {
            return (int) $simpanan->saldo;
        }

        $metode = $produk->metode_bunga ?: 'saldo_rata2';
        $awal = self::saldoPada($simpanan, $mulai->copy()->subDay());
        $akhir = self::saldoPada($simpanan, $selesai);

        return match ($metode) {
            'saldo_akhir' => $akhir,
            'saldo_harian' => self::saldoRataHarian($simpanan->id, $mulai, $selesai, $awal, (int) $simpanan->saldo),
            default => (int) round(($awal + $akhir) / 2),
        };
    }

    private static function saldoPada(Simpanan $simpanan, Carbon $tanggal): int
    {
        $trx = SimpananTransaksi::query()
            ->where('simpanan_id', $simpanan->id)
            ->whereDate('tanggal', '<=', $tanggal->toDateString())
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        if ($trx) {
            return (int) $trx->saldo_sesudah;
        }

        // Data awal tanpa transaksi (mis. saldo migrasi): pakai saldo berjalan
        // bila rekening sudah dibuka sebelum tanggal acuan.
        if ($simpanan->tanggal_buka && $simpanan->tanggal_buka->lessThanOrEqualTo($tanggal)) {
            return (int) $simpanan->saldo;
        }

        return 0;
    }

    private static function saldoRataHarian(int $simpananId, Carbon $mulai, Carbon $selesai, int $saldoAwal, int $saldoCadangan = 0): int
    {
        $byDay = SimpananTransaksi::query()
            ->where('simpanan_id', $simpananId)
            ->whereDate('tanggal', '>=', $mulai->toDateString())
            ->whereDate('tanggal', '<=', $selesai->toDateString())
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (SimpananTransaksi $t) => $t->tanggal->toDateString());

        if ($byDay->isEmpty() && $saldoAwal === 0) {
            $saldoAwal = $saldoCadangan;
        }

        $saldo = $saldoAwal;
        $jumlah = 0;
        $hari = 0;

        for ($d = $mulai->copy()->startOfDay(); $d->lessThanOrEqualTo($selesai); $d->addDay()) {
            $rows = $byDay->get($d->toDateString());
            if ($rows) {
                $saldo = (int) $rows->last()->saldo_sesudah;
            }
            $jumlah += $saldo;
            $hari++;
        }

        return $hari > 0 ? (int) round($jumlah / $hari) : 0;
    }

    private static function coa(?int $id, string $kode, string $label): Coa
    {
        $coa = $id ? Coa::find($id) : null;
        $coa ??= Coa::where('kode', $kode)->first();

        if (! $coa) {
            throw new InvalidArgumentException("COA {$kode} ({$label}) tidak ditemukan. Jalankan ChartOfAccountsSeeder.");
        }

        return $coa;
    }
}
