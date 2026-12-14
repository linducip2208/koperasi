<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman', function (Blueprint $table) {
            if (! Schema::hasColumn('pinjaman', 'dps_status')) {
                $table->string('dps_status', 20)->default('not_required')->after('kolektabilitas');
                $table->foreignId('dps_user_id')->nullable()->after('dps_status')->constrained('users')->nullOnDelete();
                $table->timestamp('dps_at')->nullable()->after('dps_user_id');
                $table->text('dps_catatan')->nullable()->after('dps_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman', function (Blueprint $table) {
            if (Schema::hasColumn('pinjaman', 'dps_status')) {
                $table->dropConstrainedForeignId('dps_user_id');
                $table->dropColumn(['dps_status', 'dps_at', 'dps_catatan']);
            }
        });
    }
};
