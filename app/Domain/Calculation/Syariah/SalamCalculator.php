<?php

namespace App\Domain\Calculation\Syariah;

use App\Domain\Calculation\InterestCalculator;

/**
 * Salam — jual-beli pesanan dengan pembayaran di muka oleh koperasi.
 * Dalam modul pembiayaan, harga pesanan (pokok + margin) diselesaikan
 * pada akhir tenor (bullet) saat barang diserahkan; angsuran sebelumnya 0.
 * opts['bayar_dimuka_persen'] hanya informatif untuk dokumen akad.
 */
class SalamCalculator implements InterestCalculator
{
    public function generate(int $pokok, float $rate, int $tenor, array $opts = []): array
    {
        $tahun = max(1, $tenor / 12);
        $marginTotal = (int) round($pokok * ($rate / 100) * $tahun);
        $totalJual = $pokok + $marginTotal;
        $tenor = max(1, $tenor);

        $schedule = [];
        $sisaPokok = $pokok;

        for ($i = 1; $i <= $tenor; $i++) {
            $isLast = $i === $tenor;

            $schedule[] = [
                'angsuran_ke' => $i,
                'pokok' => $isLast ? $sisaPokok : 0,
                'margin' => $isLast ? $marginTotal : 0,
                'total' => $isLast ? $totalJual : 0,
                'saldo_pokok' => $isLast ? 0 : $sisaPokok,
            ];

            if ($isLast) {
                $sisaPokok = 0;
            }
        }

        return [
            'total_pokok' => $pokok,
            'total_margin' => $marginTotal,
            'total_bayar' => $totalJual,
            'schedule' => $schedule,
        ];
    }

    public function name(): string
    {
        return 'Salam (Pesanan di Muka)';
    }
}
