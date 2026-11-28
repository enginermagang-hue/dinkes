<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retur', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan');
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->string('jenis', 20);
            $table->string('status', 20)->default('draf');
            $table->string('alasan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur');
    }
};
