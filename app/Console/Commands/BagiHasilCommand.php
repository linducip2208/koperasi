<?php

namespace App\Console\Commands;

use App\Domain\Syariah\BagiHasilService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class BagiHasilCommand extends Command
{
    protected $signature = 'koperasi:bagi-hasil
        {--periode= : Periode YYYY-MM (default: bulan lalu)}
        {--pool= : Pool pendapatan yang dibagihasilkan (default: margin/ujrah syariah periode)}';

    protected $description = 'Distribusikan bagi hasil simpanan mudharabah sesuai nisbah (berjurnal + idempotent)';

    public function handle(): int
    {
        $periode = (string) ($this->option('periode') ?: now()->subMonthNoOverflow()->format('Y-m'));

        if (! preg_match('/^\d{4}-\d{2}$/', $periode)) {
            $this->error('Format --periode harus YYYY-MM.');

            return self::FAILURE;
        }

        $pool = $this->option('pool');
        if ($pool === null || $pool === '') {
            $pool = BagiHasilService::poolDariPendapatan($periode);
            $this->line("Pool otomatis dari pendapatan syariah {$periode}: Rp ".number_format($pool, 0, ',', '.'));
        } else {
            $pool = (int) $pool;
        }

        if ($pool <= 0) {
            $this->warn('Pool bagi hasil 0 — tidak ada yang didistribusikan.');

            return self::SUCCESS;
        }

        try {
            $hasil = BagiHasilService::distribusikan((int) $pool, $periode, Carbon::createFromFormat('Y-m-d', $periode.'-01')->endOfMonth());
        } catch (\Throwable $e) {
            $this->error('Gagal distribusi bagi hasil: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Bagi hasil %s: pool Rp %s → anggota Rp %s, koperasi Rp %s, %d rekening dibayar.',
            $periode,
            number_format($hasil['pool'], 0, ',', '.'),
            number_format($hasil['total_anggota'], 0, ',', '.'),
            number_format($hasil['total_koperasi'], 0, ',', '.'),
            $hasil['dibayar'],
        ));

        return self::SUCCESS;
    }
}
