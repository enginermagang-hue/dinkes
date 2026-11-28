<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengiriman', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('permintaan_id')->nullable()->constrained('permintaan')->nullOnDelete();
            $table->foreignId('lokasi_asal_id')->constrained('lokasi_penyimpanan');
            $table->foreignId('fasilitas_tujuan_id')->constrained('fasilitas');
            $table->date('tanggal_kirim');
            $table->date('tanggal_terima')->nullable();
            $table->string('status', 20)->default('disiapkan');
            $table->string('kurir', 100)->nullable();
            $table->string('nomor_resi', 50)->nullable();
            $table->foreignId('dikirim_oleh')->constrained('users');
            $table->foreignId('diterima_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['fasilitas_tujuan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman');
    }
};
