<?php

namespace App\Domain\Syariah;

use App\Domain\Akuntansi\JurnalService;
use App\Domain\Numbering\NumberingService;
use App\Models\Coa;
use App\Models\PinjamanPembayaran;
use App\Models\ProdukSimpanan;
use App\Models\Simpanan;
use App\Models\SimpananTransaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * BagiHasilService — distribusi bagi hasil simpanan mudharabah.
 *
 * Alur: pool pendapatan yang dibagihasilkan → bobot (saldo × hari aktif)
 * → nisbah anggota (basis poin) → rupiah integer via ProfitSharingCalculator.
 * Setiap penerimaan anggota dijurnal: Debit Beban Bagi Hasil, Kredit Simpanan.
 * Idempotent per periode via idempotency_key.
 */
class BagiHasilService
{
    /**
     * @return array{periode:string, pool:int, total_anggota:int, total_koperasi:int, dibayar:int, baris:array}
     */
    public static function distribusikan(int $pool, string $periode, ?Carbon $tanggal = null): array
    {
        if ($pool < 0) {
            throw new InvalidArgumentException('Pool bagi hasil tidak boleh negatif.');
        }

        [$mulai, $selesai] = self::rentang($periode);
        $tanggal ??= $selesai;
        $hariPeriode = (int) $mulai->daysInMonth;

        $produkList = ProdukSimpanan::query()
            ->where('aktif', true)
            ->where('akad_type', 'mudharabah')
            ->get();

        if ($produkList->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada produk simpanan mudharabah yang aktif.');
        }

        $peserta = [];
        $petaSimpanan = [];

        foreach ($produkList as $produk) {
            $nisbahBp = (int) round(((float) $produk->nisbah_anggota) * 100);

            $simpananList = Simpanan::query()
                ->where('produk_id', $produk->id)
                ->where('status', 'aktif')
                ->where('saldo', '>', 0)
                ->get();

            foreach ($simpananList as $simpanan) {
                $hariAktif = self::hariAktif($simpanan, $mulai, $selesai);
                if ($hariAktif <= 0) {
                    continue;
                }

                $peserta[] = [
                    'id' => $simpanan->id,
                    'saldo' => (int) $simpanan->saldo,
                    'nisbah_bp' => $nisbahBp,
                    'days' => $hariAktif,
                    'period_days' => $hariPeriode,
                ];
                $petaSimpanan[$simpanan->id] = $simpanan;
            }
        }

        $hasil = ProfitSharingCalculator::distribute($pool, $peserta);
        $dibayar = 0;

        foreach ($hasil['baris'] as $baris) {
            $jumlah = (int) ($baris['bagi_hasil'] ?? 0);
            if ($jumlah <= 0) {
                continue;
            }

            $simpanan = $petaSimpanan[$baris['id']] ?? null;
            if (! $simpanan) {
                continue;
            }

            $key = "bagi_hasil:{$periode}:{$simpanan->id}";
            if (SimpananTransaksi::where('idempotency_key', $key)->exists()) {
                continue;
            }

            DB::transaction(function () use ($simpanan, $jumlah, $key, $periode, $tanggal) {
                $simpanan = Simpanan::whereKey($simpanan->id)->lockForUpdate()->firstOrFail();
                $produk = $simpanan->produk;
                $saldoAwal = $simpanan->saldo;

                $trx = SimpananTransaksi::create([
                    'tenant_id' => $simpanan->tenant_id,
                    'simpanan_id' => $simpanan->id,
                    'nomor' => NumberingService::next('simpanan_trx', 'STR-', '{prefix}{ymd}-{seq:5}'),
                    'idempotency_key' => $key,
                    'tanggal' => $tanggal->toDateString(),
                    'jenis' => 'bagi_hasil',
                    'jumlah' => $jumlah,
                    'saldo_sebelum' => $saldoAwal,
                    'saldo_sesudah' => $saldoAwal + $jumlah,
                    'metode_bayar' => 'internal',
                    'keterangan' => "Bagi hasil mudharabah {$periode} (nisbah anggota {$produk->nisbah_anggota}%)",
                    'user_id' => auth()->id(),
                ]);

                $simpanan->update(['saldo' => $saldoAwal + $jumlah]);

                $coaBeban = self::coa('5.1.3', 'Beban Bagi Hasil Simpanan Mudharabah');
                $coaSimpanan = $produk->coa_simpanan_id
                    ? Coa::find($produk->coa_simpanan_id)
                    : null;
                $coaSimpanan ??= self::coa('2.2.1.06', 'Simpanan Mudharabah');

                $jurnal = JurnalService::create(
                    "Bagi hasil simpanan {$simpanan->nomor_rekening} {$periode}",
                    [
                        ['coa_id' => $coaBeban->id, 'debit' => $jumlah, 'kredit' => 0, 'keterangan' => 'Distribusi bagi hasil'],
                        ['coa_id' => $coaSimpanan->id, 'debit' => 0, 'kredit' => $jumlah, 'keterangan' => 'Bagi hasil masuk simpanan'],
                    ],
                    [
                        'referensi_type' => SimpananTransaksi::class,
                        'referensi_id' => $trx->id,
                        'tanggal' => $tanggal->toDateString(),
                    ]
                );

                $trx->update(['jurnal_id' => $jurnal->id]);
            });

            $dibayar++;
        }

        return [
            'periode' => $periode,
            'pool' => $pool,
            'total_anggota' => (int) $hasil['total_anggota'],
            'total_koperasi' => (int) $hasil['total_koperasi'],
            'dibayar' => $dibayar,
            'baris' => $hasil['baris'],
        ];
    }

    /** Pool default = margin/ujrah syariah yang benar-benar diterima pada periode. */
    public static function poolDariPendapatan(string $periode): int
    {
        [$mulai, $selesai] = self::rentang($periode);

        return (int) PinjamanPembayaran::query()
            ->where('status', 'disetujui')
            ->whereDate('tanggal', '>=', $mulai->toDateString())
            ->whereDate('tanggal', '<=', $selesai->toDateString())
            ->whereHas('pinjaman.produk', fn ($q) => $q->whereIn('akad_type', [
                'murabahah', 'mudharabah', 'musyarakah', 'ijarah', 'ijarah_mb',
                'qardh', 'rahn', 'salam', 'istishna', 'wakalah', 'kafalah', 'hawalah',
            ]))
            ->sum('alokasi_margin');
    }

    /** @return array{0:Carbon,1:Carbon} */
    private static function rentang(string $periode): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $periode)) {
            throw new InvalidArgumentException('Format periode harus YYYY-MM.');
        }

        $mulai = Carbon::createFromFormat('Y-m-d', $periode.'-01')->startOfMonth();
        $selesai = $mulai->copy()->endOfMonth();
        $hariIni = now()->endOfDay();

        if ($selesai->greaterThan($hariIni)) {
            $selesai = $hariIni;
        }

        return [$mulai, $selesai];
    }

    private static function hariAktif(Simpanan $simpanan, Carbon $mulai, Carbon $selesai): int
    {
        $buka = $simpanan->tanggal_buka?->copy()->startOfDay() ?? $mulai->copy();
        $awal = $buka->greaterThan($mulai) ? $buka : $mulai->copy();

        if ($awal->greaterThan($selesai)) {
            return 0;
        }

        return (int) $awal->diffInDays($selesai) + 1;
    }

    private static function coa(string $kode, string $label): Coa
    {
        $coa = Coa::where('kode', $kode)->first();

        if (! $coa) {
            throw new InvalidArgumentException("COA {$kode} ({$label}) tidak ditemukan. Jalankan ChartOfAccountsSeeder.");
        }

        return $coa;
    }
}
