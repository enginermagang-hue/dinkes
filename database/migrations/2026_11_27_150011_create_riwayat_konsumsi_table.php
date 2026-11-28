<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_konsumsi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->date('periode');
            $table->integer('jumlah_keluar')->default(0);
            $table->integer('jumlah_pasien')->nullable();
            $table->integer('jumlah_stok_akhir')->nullable();
            $table->boolean('dikunci')->default(false);
            $table->timestamps();

            $table->unique(['obat_id', 'fasilitas_id', 'periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_konsumsi');
    }
};
