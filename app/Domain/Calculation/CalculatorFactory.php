<?php

namespace App\Domain\Calculation;

use App\Domain\Calculation\Konvensional\AnuityCalculator;
use App\Domain\Calculation\Konvensional\EffectiveCalculator;
use App\Domain\Calculation\Konvensional\FlatCalculator;
use App\Domain\Calculation\Syariah\IjarahCalculator;
use App\Domain\Calculation\Syariah\IstishnaCalculator;
use App\Domain\Calculation\Syariah\KafalahCalculator;
use App\Domain\Calculation\Syariah\MudharabahCalculator;
use App\Domain\Calculation\Syariah\MurabahahCalculator;
use App\Domain\Calculation\Syariah\MusyarakahCalculator;
use App\Domain\Calculation\Syariah\QardhCalculator;
use App\Domain\Calculation\Syariah\RahnCalculator;
use App\Domain\Calculation\Syariah\SalamCalculator;
use App\Domain\Calculation\Syariah\WakalahCalculator;
use InvalidArgumentException;

class CalculatorFactory
{
    public const KONVENSIONAL = ['flat', 'efektif', 'anuitas'];

    public const SYARIAH = [
        'murabahah', 'mudharabah', 'musyarakah', 'ijarah', 'ijarah_mb',
        'qardh', 'rahn', 'salam', 'istishna',
        'wakalah', 'kafalah', 'hawalah',
    ];

    public static function for(string $metode): InterestCalculator
    {
        return match ($metode) {
            'flat' => new FlatCalculator,
            'efektif', 'menurun' => new EffectiveCalculator,
            'anuitas' => new AnuityCalculator,
            'murabahah' => new MurabahahCalculator,
            'salam' => new SalamCalculator,
            'istishna' => new IstishnaCalculator,
            'mudharabah' => new MudharabahCalculator,
            'musyarakah' => new MusyarakahCalculator,
            'ijarah' => new IjarahCalculator,
            'ijarah_mb' => new class extends IjarahCalculator
            {
                public function generate(int $pokok, float $rate, int $tenor, array $opts = []): array
                {
                    $opts['mb'] = true;

                    return parent::generate($pokok, $rate, $tenor, $opts);
                }
            },
            'rahn' => new RahnCalculator,
            'wakalah', 'hawalah' => new WakalahCalculator,
            'kafalah' => new KafalahCalculator,
            'qardh' => new QardhCalculator,
            default => throw new InvalidArgumentException("Metode '{$metode}' tidak dikenal."),
        };
    }

    public static function options(): array
    {
        return [
            'Konvensional' => [
                'flat' => 'Bunga Flat',
                'efektif' => 'Bunga Menurun (Efektif)',
                'anuitas' => 'Anuitas',
            ],
            'Syariah Jual-Beli' => [
                'murabahah' => 'Murabahah',
                'salam' => 'Salam (Pesanan)',
                'istishna' => 'Istishna (Pesanan Produksi)',
            ],
            'Syariah Bagi Hasil' => [
                'mudharabah' => 'Mudharabah',
                'musyarakah' => 'Musyarakah',
            ],
            'Syariah Sewa' => [
                'ijarah' => 'Ijarah',
                'ijarah_mb' => 'Ijarah Muntahiya Bittamlik',
            ],
            'Syariah Pinjaman & Gadai' => [
                'qardh' => 'Qardh (Kebajikan)',
                'rahn' => 'Rahn (Gadai)',
            ],
            'Syariah Jasa & Pengalihan' => [
                'wakalah' => 'Wakalah (Perwakilan)',
                'kafalah' => 'Kafalah (Penjaminan)',
                'hawalah' => 'Hawalah (Pengalihan Utang)',
            ],
        ];
    }

    /** Opsi metode sesuai mode operasi tenant (konvensional/syariah/dual). */
    public static function optionsForMode(string $mode): array
    {
        $options = self::options();

        return match ($mode) {
            'syariah' => array_diff_key($options, ['Konvensional' => true]),
            'konvensional' => ['Konvensional' => $options['Konvensional']],
            default => $options,
        };
    }

    /** Opsi akad pinjaman sesuai mode operasi. */
    public static function akadOptionsForMode(string $mode): array
    {
        $konvensional = ['konvensional' => 'Konvensional'];
        $syariah = [
            'murabahah' => 'Murabahah (Jual-Beli)',
            'mudharabah' => 'Mudharabah (Bagi Hasil)',
            'musyarakah' => 'Musyarakah (Kemitraan)',
            'ijarah' => 'Ijarah (Sewa)',
            'ijarah_mb' => 'Ijarah Muntahiya Bittamlik',
            'qardh' => 'Qardh (Pinjaman Kebajikan)',
            'rahn' => 'Rahn (Gadai)',
            'salam' => 'Salam (Pesanan)',
            'istishna' => 'Istishna (Pesanan Produksi)',
            'wakalah' => 'Wakalah (Perwakilan)',
            'kafalah' => 'Kafalah (Penjaminan)',
            'hawalah' => 'Hawalah (Pengalihan Utang)',
        ];

        return match ($mode) {
            'syariah' => $syariah,
            'konvensional' => $konvensional,
            default => array_merge($konvensional, $syariah),
        };
    }
}
