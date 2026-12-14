<?php

namespace App\Domain\Calculation\Syariah;

use App\Domain\Calculation\InterestCalculator;

/**
 * Istishna — pesanan produksi. Harga jual = pokok + margin.
 *
 * Dua pola:
 * 1. Default: uang muka (DP) pada angsuran pertama, sisanya dicicil.
 * 2. Termin: opts['termin'] = [['persen'=>30,'bulan'=>1], ...] —
 *    pembayaran per milestone produksi (total persen harus 100).
 */
class IstishnaCalculator implements InterestCalculator
{
    public function generate(int $pokok, float $rate, int $tenor, array $opts = []): array
    {
        $tahun = max(1, $tenor / 12);
        $marginTotal = (int) round($pokok * ($rate / 100) * $tahun);
        $totalJual = $pokok + $marginTotal;

        $termin = $this->normalisasiTermin($opts['termin'] ?? []);

        return $termin
            ? $this->dariTermin($pokok, $marginTotal, $totalJual, $termin)
            : $this->dariDp($pokok, $marginTotal, $totalJual, $tenor, (float) ($opts['uang_muka_persen'] ?? 20));
    }

    private function dariDp(int $pokok, int $marginTotal, int $totalJual, int $tenor, float $dpPersen): array
    {
        $dpPersen = max(0, min(100, $dpPersen));
        $dp = (int) round($totalJual * $dpPersen / 100);
        $tenor = max(1, $tenor);
        $sisa = $totalJual - $dp;

        $schedule = [];
        $totalPokok = 0;
        $totalMargin = 0;
        $persenPokok = $totalJual > 0 ? $pokok / $totalJual : 0;

        $sisaTotal = $totalJual;
        $sisaPokok = $pokok;
        $sisaMargin = $marginTotal;

        for ($i = 1; $i <= $tenor; $i++) {
            $isLast = $i === $tenor;

            if ($tenor === 1) {
                $thisTotal = $sisaTotal;
            } elseif ($i === 1) {
                $thisTotal = $dp;
            } elseif ($isLast) {
                $thisTotal = $sisaTotal;
            } else {
                $thisTotal = (int) round($sisa / max(1, $tenor - 1));
            }

            $thisTotal = min($thisTotal, $sisaTotal);

            $thisPokok = $isLast
                ? $sisaPokok
                : (int) round($thisTotal * $persenPokok);
            $thisPokok = min($thisPokok, $sisaPokok);
            $thisMargin = min($thisTotal - $thisPokok, $sisaMargin);
            $thisPokok = $thisTotal - $thisMargin;

            $sisaTotal -= $thisTotal;
            $sisaPokok -= $thisPokok;
            $sisaMargin -= $thisMargin;

            $schedule[] = [
                'angsuran_ke' => $i,
                'pokok' => $thisPokok,
                'margin' => $thisMargin,
                'total' => $thisTotal,
                'saldo_pokok' => max(0, $sisaPokok),
            ];
            $totalPokok += $thisPokok;
            $totalMargin += $thisMargin;
        }

        return $this->hasil($totalPokok, $totalMargin, $schedule);
    }

    /** @param array<int, array{persen:float, bulan:int}> $termin */
    private function dariTermin(int $pokok, int $marginTotal, int $totalJual, array $termin): array
    {
        $schedule = [];
        $sisaPokok = $pokok;
        $sisaMargin = $marginTotal;
        $sisaTotal = $totalJual;

        foreach ($termin as $idx => $t) {
            $isLast = $idx === count($termin) - 1;
            $thisTotal = $isLast
                ? $sisaTotal
                : (int) round($totalJual * ($t['persen'] / 100));
            $thisTotal = min($thisTotal, $sisaTotal);

            $thisPokok = $isLast ? $sisaPokok : (int) round($thisTotal * ($totalJual > 0 ? $pokok / $totalJual : 0));
            $thisPokok = min($thisPokok, $sisaPokok);
            $thisMargin = min($thisTotal - $thisPokok, $sisaMargin);
            $thisPokok = $thisTotal - $thisMargin;

            $sisaTotal -= $thisTotal;
            $sisaPokok -= $thisPokok;
            $sisaMargin -= $thisMargin;

            $schedule[] = [
                'angsuran_ke' => $idx + 1,
                'bulan' => $t['bulan'],
                'pokok' => $thisPokok,
                'margin' => $thisMargin,
                'total' => $thisTotal,
                'saldo_pokok' => max(0, $sisaPokok),
            ];
        }

        return $this->hasil($pokok - $sisaPokok, $marginTotal - $sisaMargin, $schedule);
    }

    /** @return array<int, array{persen:float, bulan:int}> */
    private function normalisasiTermin(array $termin): array
    {
        if (empty($termin)) {
            return [];
        }

        $bersih = [];
        $totalPersen = 0;
        foreach (array_values($termin) as $i => $t) {
            $persen = (float) (is_array($t) ? ($t['persen'] ?? 0) : $t);
            if ($persen <= 0) {
                continue;
            }
            $bulan = (int) (is_array($t) ? ($t['bulan'] ?? ($i + 1)) : ($i + 1));
            $bersih[] = ['persen' => $persen, 'bulan' => max(1, $bulan)];
            $totalPersen += $persen;
        }

        // Harus mendekati 100% agar harga jual tidak hilang/berlebih.
        if (abs($totalPersen - 100) > 0.01) {
            return [];
        }

        return $bersih;
    }

    private function hasil(int $totalPokok, int $totalMargin, array $schedule): array
    {
        return [
            'total_pokok' => $totalPokok,
            'total_margin' => $totalMargin,
            'total_bayar' => $totalPokok + $totalMargin,
            'schedule' => $schedule,
        ];
    }

    public function name(): string
    {
        return 'Istishna (Pesanan Produksi)';
    }
}
