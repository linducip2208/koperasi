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
            $parent = DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '1.1.3')->value('id');
            $ada = DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '1.1.3.07')->exists();

            if (! $ada) {
                DB::table('coa')->insert([
                    'tenant_id' => $tenantId,
                    'kode' => '1.1.3.07',
                    'nama' => 'Piutang Salam',
                    'tipe' => 'aset',
                    'kelompok' => 'aset_lancar',
                    'saldo_normal' => 'debit',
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

            $salam = DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '1.1.3.07')->value('id');
            if ($salam) {
                DB::table('produk_pinjaman')
                    ->where('tenant_id', $tenantId)
                    ->where('kode', 'PJ-SYAR-SALAM')
                    ->update(['coa_pokok_id' => $salam, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
