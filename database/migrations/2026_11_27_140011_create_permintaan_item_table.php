<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('permintaan_id')->constrained('permintaan')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->integer('jumlah_diminta');
            $table->integer('jumlah_disetujui')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['permintaan_id', 'obat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_item');
    }
};
