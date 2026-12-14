<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbaikan data untuk instalasi yang sudah berjalan:
     * - tambah COA Aset Ijarah, Dana Zakat, Dana Infaq;
     * - pindahkan Simpanan Wajib dari kewajiban (2.2.1.01) ke ekuitas (3.2).
     */
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('coa')) {
            return;
        }

        $now = now();

        foreach (DB::table('tenants')->pluck('id') as $tenantId) {
            $coa = DB::table('coa')->where('tenant_id', $tenantId)->pluck('id', 'kode');

            $baru = [
                ['1.2.8', 'Aset Ijarah', 'aset', 'aset_tetap', 'debit', '1.2'],
                ['2.3', 'Dana Sosial & Titipan', 'kewajiban', 'kewajiban_jangka_pendek', 'kredit', '2'],
                ['2.3.1', 'Dana Zakat', 'kewajiban', 'kewajiban_jangka_pendek', 'kredit', '2.3'],
                ['2.3.2', 'Dana Infaq & Sedekah', 'kewajiban', 'kewajiban_jangka_pendek', 'kredit', '2.3'],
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

            $lama = DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '2.2.1.01')->value('id');
            $ekuitas = DB::table('coa')->where('tenant_id', $tenantId)->where('kode', '3.2')->value('id');

            if ($lama && $ekuitas) {
                DB::table('produk_simpanan')
                    ->where('tenant_id', $tenantId)
                    ->where('kode', 'SP-WAJIB')
                    ->where('coa_simpanan_id', $lama)
                    ->update(['coa_simpanan_id' => $ekuitas, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        // Tidak dibalik otomatis: menghapus COA dapat memutus jurnal yang sudah ada.
    }
};
