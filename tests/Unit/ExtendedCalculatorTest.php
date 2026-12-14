<?php

namespace Tests\Unit;

use App\Domain\Calculation\Konvensional\AnuityCalculator;
use App\Domain\Calculation\Konvensional\EffectiveCalculator;
use App\Domain\Calculation\Konvensional\FlatCalculator;
use App\Domain\Calculation\Syariah\IstishnaCalculator;
use App\Domain\Calculation\Syariah\MudharabahCalculator;
use App\Domain\Calculation\Syariah\MurabahahCalculator;
use App\Domain\Calculation\Syariah\SalamCalculator;
use PHPUnit\Framework\TestCase;

class ExtendedCalculatorTest extends TestCase
{
    // ─── EFFECTIVE CALCULATOR ───

    public function test_effective_calculator_returns_correct_name(): void
    {
        $calc = new EffectiveCalculator;
        $this->assertSame('Bunga Menurun (Efektif)', $calc->name());
    }

    public function test_effective_calculator_generates_correct_schedule(): void
    {
        $calc = new EffectiveCalculator;
        $result = $calc->generate(pokok: 1_000_000, rate: 12, tenor: 6);

        $this->assertSame(1_000_000, $result['total_pokok']);
        $this->assertCount(6, $result['schedule']);
        $this->assertSame(0, $result['schedule'][5]['saldo_pokok']);

        $firstMargin = $result['schedule'][0]['margin'];
        $lastMargin = $result['schedule'][5]['margin'];
        $this->assertGreaterThan($lastMargin, $firstMargin);
    }

    public function test_effective_calculator_total_is_less_than_flat(): void
    {
        $flat = (new FlatCalculator)
            ->generate(pokok: 10_000_000, rate: 12, tenor: 12);
        $effective = (new EffectiveCalculator)
            ->generate(pokok: 10_000_000, rate: 12, tenor: 12);

        $this->assertLessThan($flat['total_margin'], $effective['total_margin']);
    }

    // ─── MUDHARABAH CALCULATOR ───

    public function test_mudharabah_calculator_returns_correct_name(): void
    {
        $calc = new MudharabahCalculator;
        $this->assertSame('Mudharabah (Bagi Hasil)', $calc->name());
    }

    public function test_mudharabah_generates_schedule(): void
    {
        $calc = new MudharabahCalculator;
        $result = $calc->generate(pokok: 5_000_000, rate: 15, tenor: 12);

        $this->assertSame(5_000_000, $result['total_pokok']);
        $this->assertCount(12, $result['schedule']);
        $this->assertSame(0, $result['schedule'][11]['saldo_pokok']);
    }

    public function test_mudharabah_zero_rate(): void
    {
        $calc = new MudharabahCalculator;
        $result = $calc->generate(pokok: 1_000_000, rate: 0, tenor: 6);

        $this->assertSame(1_000_000, $result['total_pokok']);
        $this->assertSame(0, $result['total_margin']);
    }

    // ─── SALAM / ISTISHNA ───

    public function test_istishna_uang_muka_di_angsuran_pertama(): void
    {
        $calc = new IstishnaCalculator;
        $result = $calc->generate(pokok: 12_000_000, rate: 12, tenor: 12, opts: ['uang_muka_persen' => 20]);

        $this->assertCount(12, $result['schedule']);
        $this->assertGreaterThan($result['schedule'][1]['total'], $result['schedule'][0]['total']);
        $this->assertSame($result['total_bayar'], array_sum(array_column($result['schedule'], 'total')));
        $this->assertSame($result['total_pokok'], array_sum(array_column($result['schedule'], 'pokok')));
        $this->assertSame(0, $result['schedule'][11]['saldo_pokok']);
    }

    public function test_istishna_termin_per_milestone(): void
    {
        $calc = new IstishnaCalculator;
        $result = $calc->generate(pokok: 10_000_000, rate: 12, tenor: 6, opts: [
            'termin' => [
                ['persen' => 30, 'bulan' => 1],
                ['persen' => 40, 'bulan' => 3],
                ['persen' => 30, 'bulan' => 6],
            ],
        ]);

        $this->assertCount(3, $result['schedule']);
        $this->assertSame($result['total_bayar'], array_sum(array_column($result['schedule'], 'total')));
        $this->assertSame(1, $result['schedule'][0]['bulan']);
        $this->assertSame(3, $result['schedule'][1]['bulan']);
        $this->assertSame(6, $result['schedule'][2]['bulan']);
        $this->assertSame(0, $result['schedule'][2]['saldo_pokok']);
    }

    public function test_salam_bullet_di_akhir_tenor(): void
    {
        $calc = new SalamCalculator;
        $result = $calc->generate(pokok: 6_000_000, rate: 12, tenor: 6);

        $this->assertSame(0, $result['schedule'][0]['total']);
        $this->assertSame(0, $result['schedule'][4]['total']);
        $this->assertSame($result['total_bayar'], $result['schedule'][5]['total']);
        $this->assertSame(0, $result['schedule'][5]['saldo_pokok']);
    }

    // ─── CURRENCY ROUNDING ───
    public function test_all_calculators_handle_rounding(): void
    {
        $calculators = [
            new FlatCalculator,
            new EffectiveCalculator,
            new AnuityCalculator,
            new MurabahahCalculator,
            new MudharabahCalculator,
        ];

        foreach ($calculators as $calc) {
            $result = $calc->generate(pokok: 999_999, rate: 7.5, tenor: 13);

            $totalFromSchedule = 0;
            foreach ($result['schedule'] as $row) {
                $totalFromSchedule += $row['pokok'];
                $this->assertIsInt($row['pokok']);
                $this->assertIsInt($row['margin']);
                $this->assertIsInt($row['total']);
            }

            $this->assertEquals($result['total_pokok'], $totalFromSchedule);
            $this->assertSame(0, $result['schedule'][12]['saldo_pokok']);
        }
    }
}
