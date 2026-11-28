<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->integer('jumlah')->default(0);
            $table->integer('stok_min')->default(0);
            $table->integer('stok_max')->nullable();
            $table->integer('rop')->default(0);
            $table->integer('safety_stock')->default(0);
            $table->string('lokasi_rak', 50)->nullable();
            $table->dateTime('terakhir_mutasi_at')->nullable();
            $table->timestamps();

            $table->unique(['lokasi_penyimpanan_id', 'obat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok');
    }
};
