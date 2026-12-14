<?php

namespace App\Domain\Syariah;

use App\Domain\Akuntansi\JurnalService;
use App\Domain\Numbering\NumberingService;
use App\Models\Coa;
use App\Models\InvestasiBagiHasil;
use App\Models\InvestasiTerikat;
use App\Models\Kas;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * InvestasiTerikatService — PSAK 106 (dana investasi terikat).
 *
 * - Penyertaan: Debit Kas / Kredit Dana Investasi Terikat (2.4.1/2.4.2).
 * - Bagi hasil: porsi investor = pool × nisbah investor;
 *   Debit Beban Bagi Hasil Investasi (5.1.12) / Kredit Kas.
 * - Pengembalian: Debit Dana Investasi Terikat / Kredit Kas.
 */
class InvestasiTerikatService
{
    public static function catat(array $data): InvestasiTerikat
    {
        $nilai = (int) ($data['nilai_penyertaan'] ?? 0);
        if ($nilai <= 0) {
            throw new InvalidArgumentException('Nilai penyertaan harus > 0.');
        }

        $nisbahInvestor = (float) ($data['nisbah_investor'] ?? 60);
        $nisbahKoperasi = (float) ($data['nisbah_koperasi'] ?? (100 - $nisbahInvestor));

        if ($nisbahInvestor < 0 || $nisbahKoperasi < 0 || abs(($nisbahInvestor + $nisbahKoperasi) - 100) > 0.01) {
            throw new InvalidArgumentException('Nisbah investor + koperasi harus 100%.');
        }

        $kas = Kas::findOrFail($data['kas_id']);
        $jenis = (string) ($data['jenis'] ?? 'mudharabah_muqayyadah');
        $coaDana = self::coaDana($jenis);

        return DB::transaction(function () use ($data, $nilai, $nisbahInvestor, $nisbahKoperasi, $kas, $jenis, $coaDana) {
            $inv = InvestasiTerikat::create([
                'tenant_id' => $kas->tenant_id,
                'nomor' => NumberingService::next('investasi', 'INV-', '{prefix}{ymd}-{seq:5}'),
                'nama_investor' => $data['nama_investor'],
                'jenis' => $jenis,
                'akad' => $data['akad'] ?? ($jenis === 'musyarakah' ? 'musyarakah' : 'mudharabah'),
                'nilai_penyertaan' => $nilai,
                'nisbah_investor' => $nisbahInvestor,
                'nisbah_koperasi' => $nisbahKoperasi,
                'tanggal_mulai' => $data['tanggal_mulai'] ?? now()->toDateString(),
                'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'] ?? null,
                'status' => 'aktif',
                'kas_id' => $kas->id,
                'keterangan' => $data['keterangan'] ?? null,
                'user_id' => auth()->id(),
            ]);

            $jurnal = JurnalService::create(
                "Penyertaan investasi terikat {$inv->nomor} — {$inv->nama_investor}",
                [
                    ['coa_id' => $kas->coa_id, 'debit' => $nilai, 'kredit' => 0, 'keterangan' => 'Penerimaan dana investasi terikat'],
                    ['coa_id' => $coaDana->id, 'debit' => 0, 'kredit' => $nilai, 'keterangan' => 'Dana investasi terikat'],
                ],
                [
                    'referensi_type' => InvestasiTerikat::class,
                    'referensi_id' => $inv->id,
                    'tanggal' => $inv->tanggal_mulai->toDateString(),
                ]
            );

            $inv->update(['jurnal_id' => $jurnal->id]);

            return $inv->refresh();
        });
    }

    public static function distribusikan(
        InvestasiTerikat $inv,
        int $pool,
        string $periode,
        ?Carbon $tanggal = null,
    ): InvestasiBagiHasil {
        if (! preg_match('/^\d{4}-\d{2}$/', $periode)) {
            throw new InvalidArgumentException('Format periode harus YYYY-MM.');
        }
        if ($inv->status !== 'aktif') {
            throw new InvalidArgumentException('Investasi sudah selesai.');
        }
        if ($pool <= 0) {
            throw new InvalidArgumentException('Pool bagi hasil harus > 0.');
        }

        $ada = InvestasiBagiHasil::where('investasi_terikat_id', $inv->id)
            ->where('periode', $periode)->first();
        if ($ada) {
            return $ada;
        }

        $porsiInvestor = (int) round($pool * ((float) $inv->nisbah_investor / 100));
        $porsiKoperasi = $pool - $porsiInvestor;
        $tanggal ??= now();

        $kas = $inv->kas_id ? Kas::find($inv->kas_id) : null;
        if (! $kas) {
            throw new InvalidArgumentException('Kas investasi tidak ditemukan.');
        }

        return DB::transaction(function () use ($inv, $pool, $periode, $porsiInvestor, $porsiKoperasi, $tanggal, $kas) {
            $record = InvestasiBagiHasil::create([
                'tenant_id' => $inv->tenant_id,
                'investasi_terikat_id' => $inv->id,
                'periode' => $periode,
                'pool' => $pool,
                'porsi_investor' => $porsiInvestor,
                'porsi_koperasi' => $porsiKoperasi,
                'tanggal' => $tanggal->toDateString(),
                'user_id' => auth()->id(),
            ]);

            $coaBeban = self::coa('5.1.12', 'Beban Bagi Hasil Investasi Terikat');

            $jurnal = JurnalService::create(
                "Bagi hasil investasi {$inv->nomor} {$periode}",
                [
                    ['coa_id' => $coaBeban->id, 'debit' => $porsiInvestor, 'kredit' => 0, 'keterangan' => 'Bagi hasil investor'],
                    ['coa_id' => $kas->coa_id, 'debit' => 0, 'kredit' => $porsiInvestor, 'keterangan' => 'Pembayaran bagi hasil investor'],
                ],
                [
                    'referensi_type' => InvestasiBagiHasil::class,
                    'referensi_id' => $record->id,
                    'tanggal' => $tanggal->toDateString(),
                ]
            );

            $record->update(['jurnal_id' => $jurnal->id]);

            return $record->refresh();
        });
    }

    public static function kembalikan(InvestasiTerikat $inv, int $kasId, ?Carbon $tanggal = null): InvestasiTerikat
    {
        if ($inv->status !== 'aktif') {
            throw new InvalidArgumentException('Investasi sudah selesai.');
        }

        $tanggal ??= now();
        $kas = Kas::findOrFail($kasId);
        $coaDana = self::coaDana($inv->jenis);

        return DB::transaction(function () use ($inv, $kas, $coaDana, $tanggal) {
            JurnalService::create(
                "Pengembalian investasi terikat {$inv->nomor}",
                [
                    ['coa_id' => $coaDana->id, 'debit' => (int) $inv->nilai_penyertaan, 'kredit' => 0, 'keterangan' => 'Pengembalian dana investasi'],
                    ['coa_id' => $kas->coa_id, 'debit' => 0, 'kredit' => (int) $inv->nilai_penyertaan, 'keterangan' => 'Kas keluar pengembalian'],
                ],
                [
                    'referensi_type' => InvestasiTerikat::class,
                    'referensi_id' => $inv->id,
                    'tanggal' => $tanggal->toDateString(),
                ]
            );

            $inv->update(['status' => 'selesai']);

            return $inv->refresh();
        });
    }

    private static function coaDana(string $jenis): Coa
    {
        $kode = $jenis === 'musyarakah' ? '2.4.2' : '2.4.1';

        return self::coa($kode, 'Dana Investasi Terikat');
    }

    private static function coa(string $kode, string $label): Coa
    {
        $coa = Coa::where('kode', $kode)->first();
        if (! $coa) {
            throw new InvalidArgumentException("COA {$kode} ({$label}) tidak ditemukan.");
        }

        return $coa;
    }
}
