<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resep dibuat sebelum penggunaan karena tabel penggunaan merujuk resep.id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->foreignId('dokter_id')->constrained('users');
            $table->string('pasien_ref', 50)->nullable();
            $table->string('jenis_layanan', 30);
            $table->string('status', 20)->default('draf');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep');
    }
};
