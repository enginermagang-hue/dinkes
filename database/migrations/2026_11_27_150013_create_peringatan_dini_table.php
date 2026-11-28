<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peringatan_dini', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->date('tanggal_deteksi');
            $table->string('tingkat', 20);
            $table->decimal('risk_score', 3, 2);
            $table->smallInteger('estimasi_hari_habis')->nullable();
            $table->text('rekomendasi')->nullable();
            $table->boolean('ditindaklanjuti')->default(false);
            $table->timestamps();

            $table->index(['fasilitas_id', 'tingkat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peringatan_dini');
    }
};
