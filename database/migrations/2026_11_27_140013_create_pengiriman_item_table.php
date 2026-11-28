<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengiriman_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pengiriman_id')->constrained('pengiriman')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('batch_id')->nullable()->constrained('batch')->nullOnDelete();
            $table->integer('jumlah');
            $table->integer('jumlah_diterima')->nullable();
            $table->integer('selisih')->default(0);
            $table->timestamps();

            $table->index(['pengiriman_id', 'obat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_item');
    }
};
