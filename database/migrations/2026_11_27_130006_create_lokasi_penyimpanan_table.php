<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokasi_penyimpanan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->string('nama', 100);
            $table->string('jenis', 30);
            $table->string('zona', 100)->nullable();
            $table->string('suhu', 50)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['fasilitas_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi_penyimpanan');
    }
};
