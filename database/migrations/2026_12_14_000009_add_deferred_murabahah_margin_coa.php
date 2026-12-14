<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('coa')) {
            return;
        }

        $now = now();

        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            if (DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '2.1.4')->exists()) {
                continue;
            }

            $parent = DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '2.1')->value('id');

            DB::table('coa')->insert([
                'tenant_id' => $tenantId,
                'kode' => '2.1.4',
                'nama' => 'Margin Murabahah Ditangguhkan',
                'tipe' => 'kewajiban',
                'kelompok' => 'kewajiban_jangka_pendek',
                'saldo_normal' => 'kredit',
                'parent_id' => $parent,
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

    public function down(): void
    {
        //
    }
};
