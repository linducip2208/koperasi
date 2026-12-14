<?php

namespace App\Domain\Pinjaman;

use App\Domain\Akuntansi\JurnalService;
use App\Models\Coa;
use App\Models\Jurnal;
use App\Models\JurnalDetail;
use App\Models\Pinjaman;
use Carbon\Carbon;
use InvalidArgumentException;

/**
 * PpapService — Penyisihan Penghapusan Aktiva Produktif.
 *
 * Tarif per kolektabilitas (koperasi): lancar 1%, DPK 5%,
 * kurang lancar 15%, diragukan 50%, macet 100%.
 * Jurnal: Debit Beban PPAP (5.1.5), Kredit PPAP (1.1.6).
 */
class PpapService
{
    public const TARIF = [
        'lancar' => 0.01,
        'dpk' => 0.05,
        'kurang_lancar' => 0.15,
        'diragukan' => 0.50,
        'macet' => 1.00,
    ];

    /**
     * @return array{periode:string, target:int, saldo_ppap:int, provisi:int, dihitung:int, dry_run:bool}
     */
    public static function hitung(string $periode, bool $dryRun = false): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $periode)) {
            throw new InvalidArgumentException('Format periode harus YYYY-MM.');
        }

        $mulai = Carbon::createFromFormat('Y-m-d', $periode.'-01')->startOfMonth();
        $selesai = $mulai->copy()->endOfMonth();

        $pinjaman = Pinjaman::query()
            ->whereIn('status', ['aktif', 'macet'])
            ->where('saldo_pokok', '>', 0)
            ->get();

        $target = 0;
        foreach ($pinjaman as $p) {
            $tarif = self::TARIF[$p->kolektabilitas] ?? self::TARIF['lancar'];
            $target += (int) round((int) $p->saldo_pokok * $tarif);
        }

        $coaPpap = self::coa('1.1.6', 'PPAP');
        $saldoPpap = self::saldoPpap($coaPpap->id, $selesai);
        $provisi = $target - $saldoPpap;

        if ($provisi <= 0 || $dryRun) {
            return [
                'periode' => $periode,
                'target' => $target,
                'saldo_ppap' => $saldoPpap,
                'provisi' => max(0, $provisi),
                'dihitung' => $pinjaman->count(),
                'dry_run' => $dryRun,
            ];
        }

        $sudahAda = Jurnal::query()
            ->where('keterangan', 'like', "PPAP {$periode}%")
            ->exists();

        if ($sudahAda) {
            return [
                'periode' => $periode,
                'target' => $target,
                'saldo_ppap' => $saldoPpap,
                'provisi' => 0,
                'dihitung' => $pinjaman->count(),
                'dry_run' => $dryRun,
            ];
        }

        $coaBeban = self::coa('5.1.5', 'Beban PPAP');

        JurnalService::create(
            "PPAP {$periode} ({$pinjaman->count()} pinjaman)",
            [
                ['coa_id' => $coaBeban->id, 'debit' => $provisi, 'kredit' => 0, 'keterangan' => 'Provisi PPAP periode '.$periode],
                ['coa_id' => $coaPpap->id, 'debit' => 0, 'kredit' => $provisi, 'keterangan' => 'Cadangan PPAP'],
            ],
            ['tipe' => 'penyesuaian', 'tanggal' => $selesai->toDateString()]
        );

        return [
            'periode' => $periode,
            'target' => $target,
            'saldo_ppap' => $saldoPpap,
            'provisi' => $provisi,
            'dihitung' => $pinjaman->count(),
            'dry_run' => false,
        ];
    }

    private static function saldoPpap(int $coaId, Carbon $sampai): int
    {
        $q = JurnalDetail::query()
            ->where('coa_id', $coaId)
            ->whereHas('jurnal', fn ($j) => $j->where('is_posted', true)->whereDate('tanggal', '<=', $sampai->toDateString()));

        return (int) $q->sum('kredit') - (int) $q->sum('debit');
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
