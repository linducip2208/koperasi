<?php

namespace App\Domain\Calculation\Syariah;

use App\Domain\Calculation\InterestCalculator;

/**
 * Kafalah — penjaminan; pokok tidak dicairkan sebagai utang, hanya ujrah.
 * Semua baris pokok = 0, margin = ujrah.
 */
class KafalahCalculator implements InterestCalculator
{
    public function generate(int $pokok, float $rate, int $tenor, array $opts = []): array
    {
        $ujrah = (int) ($opts['ujrah_per_bulan'] ?? round($pokok * ($rate / 100) / 12));

        $schedule = [];
        for ($i = 1; $i <= $tenor; $i++) {
            $schedule[] = [
                'angsuran_ke' => $i,
                'pokok' => 0,
                'margin' => $ujrah,
                'total' => $ujrah,
                'saldo_pokok' => 0,
            ];
        }

        return [
            'total_pokok' => 0,
            'total_margin' => $ujrah * $tenor,
            'total_bayar' => $ujrah * $tenor,
            'schedule' => $schedule,
        ];
    }

    public function name(): string
    {
        return 'Kafalah (Penjaminan)';
    }
}
