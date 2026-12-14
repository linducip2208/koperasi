<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Normalisasi produk konvensional bawaan: nilai lama 1,5/2,0/1,8
     * dimaksudkan per bulan, sedangkan kalkulator memakai % per tahun.
     * Hanya menyentuh kode produk bawaan dengan nilai <= 3%.
     */
    public function up(): void
    {
        $map = [
            'PJ-KONV-FLAT' => 18.0,
            'PJ-KONV-EFK' => 24.0,
            'PJ-KONV-ANUITAS' => 21.6,
        ];

        foreach ($map as $kode => $bunga) {
            DB::table('produk_pinjaman')
                ->where('kode', $kode)
                ->where('akad_type', 'konvensional')
                ->where('bunga_persen', '<=', 3)
                ->update(['bunga_persen' => $bunga, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Tidak dibalik: nilai lama ambigu (bulanan vs tahunan).
    }
};
