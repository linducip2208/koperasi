<?php

namespace App\Domain\Calculation\Syariah;

use App\Domain\Calculation\InterestCalculator;

/**
 * Rahn — qardh bergadai: pokok dikembalikan (bullet) + ujrah penitipan.
 * opts['ujrah_per_bulan'] atau opts['cicil_pokok'].
 */
class RahnCalculator implements InterestCalculator
{
    public function generate(int $pokok, float $rate, int $tenor, array $opts = []): array
    {
        $ujrah = (int) ($opts['ujrah_per_bulan'] ?? round($pokok * ($rate / 100) / 12));
        $cicilPokok = (bool) ($opts['cicil_pokok'] ?? false);
        $pokokPerBulan = $cicilPokok ? (int) round($pokok / max(1, $tenor)) : 0;

        $schedule = [];
        $sisa = $pokok;
        $totalPokok = 0;
        $totalMargin = 0;

        for ($i = 1; $i <= $tenor; $i++) {
            $thisPokok = $i === $tenor ? $sisa : $pokokPerBulan;
            $sisa -= $thisPokok;

            $schedule[] = [
                'angsuran_ke' => $i,
                'pokok' => $thisPokok,
                'margin' => $ujrah,
                'total' => $thisPokok + $ujrah,
                'saldo_pokok' => max(0, $sisa),
            ];
            $totalPokok += $thisPokok;
            $totalMargin += $ujrah;
        }

        return [
            'total_pokok' => $totalPokok,
            'total_margin' => $totalMargin,
            'total_bayar' => $totalPokok + $totalMargin,
            'schedule' => $schedule,
        ];
    }

    public function name(): string
    {
        return 'Rahn (Gadai)';
    }
}
