<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Pastikan COA dana zakat/infaq berada di bawah parent 2.3. */
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('coa')) {
            return;
        }

        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            $parent = DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '2.3')->value('id');

            if ($parent) {
                DB::table('coa')
                    ->where('tenant_id', $tenantId)
                    ->whereIn('kode', ['2.3.1', '2.3.2'])
                    ->whereNull('parent_id')
                    ->update(['parent_id' => $parent, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
