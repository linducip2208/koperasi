<?php

namespace App\Console\Commands;

use App\Domain\Pinjaman\PpapService;
use Illuminate\Console\Command;

class HitungPpapCommand extends Command
{
    protected $signature = 'koperasi:ppap
        {--periode= : Periode YYYY-MM (default: bulan lalu)}
        {--dry-run : Hitung tanpa posting jurnal}';

    protected $description = 'Hitung dan posting penyisihan PPAP berdasarkan kolektabilitas';

    public function handle(): int
    {
        $periode = (string) ($this->option('periode') ?: now()->subMonthNoOverflow()->format('Y-m'));

        try {
            $hasil = PpapService::hitung($periode, (bool) $this->option('dry-run'));
        } catch (\Throwable $e) {
            $this->error('Gagal hitung PPAP: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'PPAP %s: %d pinjaman, target Rp %s, saldo PPAP Rp %s, provisi Rp %s%s',
            $hasil['periode'],
            $hasil['dihitung'],
            number_format($hasil['target'], 0, ',', '.'),
            number_format($hasil['saldo_ppap'], 0, ',', '.'),
            number_format($hasil['provisi'], 0, ',', '.'),
            $hasil['dry_run'] ? ' (dry-run, tidak dijurnal)' : '',
        ));

        return self::SUCCESS;
    }
}
