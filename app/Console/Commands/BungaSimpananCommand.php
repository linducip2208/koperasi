<?php

namespace App\Console\Commands;

use App\Domain\Simpanan\BungaSimpananService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class BungaSimpananCommand extends Command
{
    protected $signature = 'koperasi:bunga-simpanan
        {--periode=bulanan : bulanan|harian}
        {--bulan= : Periode bulanan dalam format YYYY-MM (default: bulan lalu)}';

    protected $description = 'Hitung & posting bunga simpanan konvensional (selalu berjurnal, tanpa menyentuh produk syariah)';

    public function handle(): int
    {
        $periode = $this->option('periode') ?? 'bulanan';

        if (! in_array($periode, ['harian', 'bulanan'], true)) {
            $this->error('Periode tidak valid. Gunakan: harian atau bulanan');

            return self::FAILURE;
        }

        $acuan = $periode === 'bulanan'
            ? now()->subMonthNoOverflow()
            : now();

        if ($this->option('bulan')) {
            $bulan = (string) $this->option('bulan');
            if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                $this->error('Format --bulan harus YYYY-MM.');

                return self::FAILURE;
            }
            $acuan = Carbon::createFromFormat('Y-m-d', $bulan.'-01');
        }

        try {
            $hasil = BungaSimpananService::post($periode, $acuan);
        } catch (\Throwable $e) {
            $this->error('Gagal posting bunga: '.$e->getMessage());
            Log::error('koperasi:bunga-simpanan gagal — '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Bunga %s %s: %d simpanan, bruto Rp %s, PPh Rp %s, neto Rp %s, dilewati %d.',
            $periode,
            $acuan->format('Y-m'),
            $hasil['posted'],
            number_format($hasil['bruto'], 0, ',', '.'),
            number_format($hasil['pph'], 0, ',', '.'),
            number_format($hasil['neto'], 0, ',', '.'),
            $hasil['skipped'],
        ));

        Log::info('koperasi:bunga-simpanan selesai', array_merge($hasil, [
            'periode' => $periode,
            'bulan' => $acuan->format('Y-m'),
        ]));

        return self::SUCCESS;
    }
}
