<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peringatan_stok', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->string('jenis', 20);
            $table->string('tingkat', 20);
            $table->foreignId('referensi_id')->nullable()->constrained('batch')->nullOnDelete();
            $table->string('status', 20)->default('aktif');
            $table->dateTime('dibuat_at');
            $table->timestamps();

            $table->index(['fasilitas_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peringatan_stok');
    }
};
