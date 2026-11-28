<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemusnahan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan');
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->string('alasan', 255);
            $table->string('status', 20)->default('draf');
            $table->string('berita_acara_path', 255)->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemusnahan');
    }
};
