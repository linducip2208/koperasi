<?php

namespace App\Domain\Syariah;

use App\Domain\Akuntansi\JurnalService;
use App\Domain\Akuntansi\LaporanKeuanganService;
use App\Domain\Numbering\NumberingService;
use App\Models\Coa;
use App\Models\Kas;
use App\Models\Setting;
use App\Models\ZakatTransaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ZakatService — penerimaan & penyaluran zakat/infaq/sedekah.
 *
 * Dana zakat bukan pendapatan koperasi. Jurnal:
 * - masuk : Debit Kas, Kredit Dana Zakat / Dana Infaq.
 * - keluar: Debit Dana Zakat / Dana Infaq, Kredit Kas.
 */
class ZakatService
{
    public const JENIS = [
        'zakat_fitrah', 'zakat_maal', 'infaq', 'sedekah', 'fidyah', 'wakaf',
    ];

    /**
     * Zakat maal 2,5% dari harta bersih bila mencapai nisab.
     *
     * @return array{harta:int, hutang:int, dasar:int, nisab:int, wajib:bool, zakat:int}
     */
    public static function hitungZakatMaal(int $harta, int $hutang = 0, ?int $nisab = null): array
    {
        $dasar = max(0, $harta - $hutang);
        $nisab ??= (int) Setting::get('zakat_nisab', '85000000', 'zakat');
        $wajib = $dasar >= $nisab;

        return [
            'harta' => $harta,
            'hutang' => $hutang,
            'dasar' => $dasar,
            'nisab' => $nisab,
            'wajib' => $wajib,
            'zakat' => $wajib ? (int) round($dasar * 0.025) : 0,
        ];
    }

    /** Zakat fitrah: jiwa × 2,5 kg beras × harga per kg. */
    public static function hitungZakatFitrah(int $jiwa, int $hargaBerasPerKg = 15_000, float $kgPerJiwa = 2.5): int
    {
        if ($jiwa <= 0 || $hargaBerasPerKg <= 0) {
            return 0;
        }

        return (int) round($jiwa * $kgPerJiwa * $hargaBerasPerKg);
    }

    /**
     * Laporan sumber & penggunaan dana (PSAK 109): zakat dan infaq/sedekah.
     *
     * @return array<int, array{fund:string, saldo_awal:int, penerimaan:int, penyaluran:int, saldo_akhir:int}>
     */
    public static function laporanDana(string $dari, string $sampai): array
    {
        $funds = [
            'Dana Zakat' => ['kode' => '2.3.1', 'jenis' => ['zakat_fitrah', 'zakat_maal']],
            'Dana Infaq & Sedekah' => ['kode' => '2.3.2', 'jenis' => ['infaq', 'sedekah', 'fidyah', 'wakaf']],
        ];

        $rows = [];
        foreach ($funds as $nama => $cfg) {
            $coa = Coa::where('kode', $cfg['kode'])->first();
            if (! $coa) {
                continue;
            }

            $awal = (int) LaporanKeuanganService::saldoAkun($coa, null, Carbon::parse($dari)->subDay()->toDateString());
            $masuk = (int) ZakatTransaksi::whereIn('jenis', $cfg['jenis'])->where('arah', 'masuk')
                ->whereDate('tanggal', '>=', $dari)->whereDate('tanggal', '<=', $sampai)->sum('jumlah');
            $keluar = (int) ZakatTransaksi::whereIn('jenis', $cfg['jenis'])->where('arah', 'keluar')
                ->whereDate('tanggal', '>=', $dari)->whereDate('tanggal', '<=', $sampai)->sum('jumlah');
            $akhir = (int) LaporanKeuanganService::saldoAkun($coa, null, $sampai);

            $rows[] = [
                'fund' => $nama,
                'saldo_awal' => $awal,
                'penerimaan' => $masuk,
                'penyaluran' => $keluar,
                'saldo_akhir' => $akhir,
            ];
        }

        return $rows;
    }

    public static function catat(array $data): ZakatTransaksi
    {
        $jenis = (string) ($data['jenis'] ?? '');
        if (! in_array($jenis, self::JENIS, true)) {
            throw new InvalidArgumentException('Jenis zakat/infaq tidak valid.');
        }

        $jumlah = (int) ($data['jumlah'] ?? 0);
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah harus > 0.');
        }

        $arah = ($data['arah'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
        $kas = Kas::findOrFail($data['kas_id']);
        $coaKas = $kas->coa;
        if (! $coaKas) {
            throw new InvalidArgumentException('Kas belum terhubung ke COA.');
        }

        $coaDana = self::coaDana($jenis);

        return DB::transaction(function () use ($data, $jenis, $jumlah, $arah, $kas, $coaKas, $coaDana) {
            $trx = ZakatTransaksi::create([
                'tenant_id' => $kas->tenant_id,
                'nomor' => NumberingService::next('zakat', 'ZK-', '{prefix}{ymd}-{seq:5}'),
                'tanggal' => $data['tanggal'] ?? now()->toDateString(),
                'arah' => $arah,
                'jenis' => $jenis,
                'muzakki_nama' => $data['muzakki_nama'] ?? null,
                'anggota_id' => $data['anggota_id'] ?? null,
                'jumlah' => $jumlah,
                'kas_id' => $kas->id,
                'keterangan' => $data['keterangan'] ?? null,
                'user_id' => auth()->id(),
            ]);

            $lines = $arah === 'masuk'
                ? [
                    ['coa_id' => $coaKas->id, 'debit' => $jumlah, 'kredit' => 0, 'keterangan' => 'Penerimaan '.$jenis],
                    ['coa_id' => $coaDana->id, 'debit' => 0, 'kredit' => $jumlah, 'keterangan' => 'Dana '.$jenis],
                ]
                : [
                    ['coa_id' => $coaDana->id, 'debit' => $jumlah, 'kredit' => 0, 'keterangan' => 'Penyaluran '.$jenis],
                    ['coa_id' => $coaKas->id, 'debit' => 0, 'kredit' => $jumlah, 'keterangan' => 'Kas keluar '.$jenis],
                ];

            $jurnal = JurnalService::create(
                ucfirst($arah)." {$jenis} {$trx->nomor}",
                $lines,
                [
                    'referensi_type' => ZakatTransaksi::class,
                    'referensi_id' => $trx->id,
                    'tanggal' => $trx->tanggal->toDateString(),
                ]
            );

            $trx->update(['jurnal_id' => $jurnal->id]);

            return $trx;
        });
    }

    private static function coaDana(string $jenis): Coa
    {
        $kode = in_array($jenis, ['zakat_fitrah', 'zakat_maal'], true) ? '2.3.1' : '2.3.2';

        $coa = Coa::where('kode', $kode)->first()
            ?? Coa::where('kode', '3.6')->first();

        if (! $coa) {
            throw new InvalidArgumentException("COA {$kode} / 3.6 (Dana Sosial) tidak ditemukan.");
        }

        return $coa;
    }
}
