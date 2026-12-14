<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman_akad_dokumen', function (Blueprint $table) {
            if (! Schema::hasColumn('pinjaman_akad_dokumen', 'signature_hash')) {
                $table->string('signature_hash', 64)->nullable()->after('file_hash');
                $table->timestamp('signature_at')->nullable()->after('signature_hash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman_akad_dokumen', function (Blueprint $table) {
            if (Schema::hasColumn('pinjaman_akad_dokumen', 'signature_hash')) {
                $table->dropColumn(['signature_hash', 'signature_at']);
            }
        });
    }
};
