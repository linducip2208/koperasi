<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('istishna_progres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pinjaman_id')->constrained('pinjaman')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('persentase', 5, 2);
            $table->string('status', 20)->default('dicatat'); // dicatat|ditagihkan
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'pinjaman_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('istishna_progres');
    }
};
