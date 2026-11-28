<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggunaan', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->foreignId('resep_id')->nullable()->constrained('resep')->nullOnDelete();
            $table->date('tanggal');
            $table->string('jenis_layanan', 30);
            $table->foreignId('diagnosa_id')->nullable()->constrained('diagnosa')->nullOnDelete();
            $table->string('pasien_ref', 50)->nullable();
            $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['fasilitas_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan');
    }
};
