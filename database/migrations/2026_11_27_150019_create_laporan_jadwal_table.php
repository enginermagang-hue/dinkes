<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_jadwal', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('frekuensi', 20);
            $table->json('penerima')->nullable();
            $table->string('format', 10)->default('pdf');
            $table->boolean('aktif')->default(true);
            $table->dateTime('next_run_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_jadwal');
    }
};
