<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pinjaman_akad_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pinjaman_id')->constrained('pinjaman')->cascadeOnDelete();
            $table->unsignedInteger('versi')->default(1);
            $table->string('file_path');
            $table->string('file_hash', 64)->nullable();
            $table->date('signed_at')->nullable();
            $table->string('signed_by_name')->nullable();
            $table->foreignId('signed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['pinjaman_id', 'versi']);
            $table->index(['tenant_id', 'pinjaman_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pinjaman_akad_dokumen');
    }
};
