<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman_akad_dokumen', function (Blueprint $table) {
            if (! Schema::hasColumn('pinjaman_akad_dokumen', 'signature_provider')) {
                $table->string('signature_provider', 30)->nullable()->after('signature_hash');
                $table->string('signature_ref', 120)->nullable()->after('signature_provider');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman_akad_dokumen', function (Blueprint $table) {
            if (Schema::hasColumn('pinjaman_akad_dokumen', 'signature_provider')) {
                $table->dropColumn(['signature_provider', 'signature_ref']);
            }
        });
    }
};
