<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prediksi_kebutuhan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->date('periode_prediksi');
            $table->integer('prediksi_jumlah');
            $table->decimal('confidence', 5, 2);
            $table->string('metode', 50);
            $table->string('faktor_pendorong', 255)->nullable();
            $table->dateTime('dihitung_at');
            $table->timestamps();

            $table->unique(['obat_id', 'fasilitas_id', 'periode_prediksi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prediksi_kebutuhan');
    }
};
