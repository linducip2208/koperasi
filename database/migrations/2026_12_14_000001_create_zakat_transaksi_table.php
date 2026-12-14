<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zakat_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal');
            $table->string('arah', 10)->default('masuk'); // masuk|keluar
            $table->string('jenis', 30); // zakat_fitrah|zakat_maal|infaq|sedekah|fidyah|wakaf
            $table->string('muzakki_nama')->nullable();
            $table->foreignId('anggota_id')->nullable()->constrained('anggota')->nullOnDelete();
            $table->bigInteger('jumlah');
            $table->foreignId('kas_id')->nullable()->constrained('kas')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->foreignId('jurnal_id')->nullable()->constrained('jurnal')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'tanggal']);
            $table->index(['tenant_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zakat_transaksi');
    }
};
