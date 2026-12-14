<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Produk salam/istishna sudah punya kalkulator sendiri, bukan lagi alias murabahah. */
    public function up(): void
    {
        DB::table('produk_pinjaman')
            ->where('kode', 'PJ-SYAR-SALAM')
            ->where('metode_perhitungan', 'murabahah')
            ->update(['metode_perhitungan' => 'salam', 'updated_at' => now()]);

        DB::table('produk_pinjaman')
            ->where('kode', 'PJ-SYAR-ISTISHNA')
            ->where('metode_perhitungan', 'murabahah')
            ->update(['metode_perhitungan' => 'istishna', 'updated_at' => now()]);
    }

    public function down(): void
    {
        //
    }
};
