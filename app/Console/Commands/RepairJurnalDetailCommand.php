<?php

namespace App\Console\Commands;

use App\Support\Tenant\CurrentTenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Repair jurnal lama yang tidak memiliki baris jurnal_detail.
 *
 * Data demo lama bisa memiliki header jurnal tetapi detailnya kosong,
 * sehingga neraca/laba-rugi tampil nol. Command ini membuat 2 baris
 * balance (debit/kredit) berdasarkan tipe jurnal. Idempotent:
 * hanya menyentuh jurnal yang benar-benar belum punya detail.
 */
class RepairJurnalDetailCommand extends Command
{
    protected $signature = 'koperasi:repair-jurnal-detail
        {--tenant= : ID tenant (default: semua)}
        {--dry-run : Hitung tanpa menulis}';

    protected $description = 'Lengkapi jurnal_detail yang kosong agar laporan keuangan seimbang';

    /** @var array<string, array{0:string,1:string}> */
    private const MAP = [
        'simpanan' => ['1.1.1.01', '2.2.1.02'],
        'pinjaman' => ['1.1.3.01', '1.1.1.01'],
        'kas' => ['1.1.1.02', '1.1.1.01'],
        'penyesuaian' => ['5.1.99', '1.1.1.01'],
        'umum' => ['1.1.1.01', '3.10'],
    ];

    public function handle(): int
    {
        $tenantIds = $this->option('tenant')
            ? [(int) $this->option('tenant')]
            : DB::table('tenants')->pluck('id')->all();

        $dry = (bool) $this->option('dry-run');
        $total = 0;
        $skipped = 0;

        foreach ($tenantIds as $tenantId) {
            CurrentTenant::set((int) $tenantId);

            $coa = DB::table('coa')->where('tenant_id', $tenantId)->pluck('id', 'kode');

            $journals = DB::table('jurnal as j')
                ->leftJoin('jurnal_detail as d', 'd.jurnal_id', '=', 'j.id')
                ->whereNull('d.id')
                ->where('j.tenant_id', $tenantId)
                ->where('j.is_posted', true)
                ->select('j.*')
                ->get();

            $bar = $this->output->createProgressBar($journals->count());
            $bar->start();

            foreach ($journals as $j) {
                if ((int) $j->total_debit !== (int) $j->total_kredit) {
                    $skipped++;
                    $bar->advance();

                    continue;
                }

                $totalNominal = (int) $j->total_debit;
                if ($totalNominal <= 0) {
                    $skipped++;
                    $bar->advance();

                    continue;
                }

                [$debitKode, $kreditKode] = self::MAP[$j->tipe] ?? self::MAP['umum'];
                $debitId = $coa->get($debitKode) ?? $coa->first();
                $kreditId = $coa->get($kreditKode) ?? $coa->last();

                if (! $debitId || ! $kreditId || $debitId == $kreditId) {
                    $skipped++;
                    $bar->advance();

                    continue;
                }

                if (! $dry) {
                    DB::table('jurnal_detail')->insert([
                        [
                            'tenant_id' => $tenantId,
                            'jurnal_id' => $j->id,
                            'coa_id' => $debitId,
                            'debit' => $totalNominal,
                            'kredit' => 0,
                            'keterangan' => 'Repair debit — '.($j->keterangan ?? $j->tipe),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        [
                            'tenant_id' => $tenantId,
                            'jurnal_id' => $j->id,
                            'coa_id' => $kreditId,
                            'debit' => 0,
                            'kredit' => $totalNominal,
                            'keterangan' => 'Repair kredit — '.($j->keterangan ?? $j->tipe),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    ]);
                }

                $total++;
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
        }

        $this->info(($dry ? '[dry-run] ' : '')."Jurnal dilengkapi: {$total}, dilewati: {$skipped}.");

        return self::SUCCESS;
    }
}
