<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investasi_terikat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nomor', 40)->unique();
            $table->string('nama_investor');
            $table->string('jenis', 30)->default('mudharabah_muqayyadah'); // mudharabah_muqayyadah|musyarakah
            $table->string('akad', 30)->default('mudharabah');
            $table->bigInteger('nilai_penyertaan');
            $table->decimal('nisbah_investor', 5, 2)->default(60);
            $table->decimal('nisbah_koperasi', 5, 2)->default(40);
            $table->date('tanggal_mulai');
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->string('status', 20)->default('aktif'); // aktif|selesai
            $table->foreignId('kas_id')->nullable()->constrained('kas')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->foreignId('jurnal_id')->nullable()->constrained('jurnal')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('investasi_bagi_hasil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('investasi_terikat_id')->constrained('investasi_terikat')->cascadeOnDelete();
            $table->string('periode', 7); // YYYY-MM
            $table->bigInteger('pool');
            $table->bigInteger('porsi_investor');
            $table->bigInteger('porsi_koperasi');
            $table->date('tanggal');
            $table->foreignId('jurnal_id')->nullable()->constrained('jurnal')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['investasi_terikat_id', 'periode']);
        });

        if (! Schema::hasTable('coa')) {
            return;
        }

        $now = now();

        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            $coa = DB::table('coa')->where('tenant_id', $tenantId)->pluck('id', 'kode');

            $baru = [
                ['2.1.5', 'Hutang Bagi Hasil Investasi Terikat', 'kewajiban', 'kewajiban_jangka_pendek', 'kredit', '2.1'],
                ['2.4', 'Dana Investasi Terikat', 'kewajiban', 'kewajiban_jangka_panjang', 'kredit', '2'],
                ['2.4.1', 'Dana Investasi Terikat — Mudharabah', 'kewajiban', 'kewajiban_jangka_panjang', 'kredit', '2.4'],
                ['2.4.2', 'Dana Investasi Terikat — Musyarakah', 'kewajiban', 'kewajiban_jangka_panjang', 'kredit', '2.4'],
                ['5.1.12', 'Beban Bagi Hasil Investasi Terikat', 'beban', 'beban_operasional', 'debit', '5.1'],
            ];

            foreach ($baru as [$kode, $nama, $tipe, $kelompok, $saldoNormal, $parentKode]) {
                if ($coa->has($kode)) {
                    continue;
                }

                DB::table('coa')->insert([
                    'tenant_id' => $tenantId,
                    'kode' => $kode,
                    'nama' => $nama,
                    'tipe' => $tipe,
                    'kelompok' => $kelompok,
                    'saldo_normal' => $saldoNormal,
                    'parent_id' => $coa->get($parentKode),
                    'is_kas' => false,
                    'is_bank' => false,
                    'is_postable' => true,
                    'is_aktif' => true,
                    'saldo_awal' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('investasi_bagi_hasil');
        Schema::dropIfExists('investasi_terikat');
    }
};
