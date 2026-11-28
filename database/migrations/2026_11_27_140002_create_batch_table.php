<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('stok_id')->constrained('stok')->cascadeOnDelete();
            $table->string('nomor_batch', 50);
            $table->date('tanggal_expired');
            $table->integer('jumlah')->default(0);
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->date('diterima_at')->nullable();
            $table->timestamps();

            $table->index(['stok_id', 'tanggal_expired']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch');
    }
};
