<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rko_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rko_id')->constrained('rko')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->integer('pemakaian_periode')->default(0);
            $table->integer('sisa_stok')->default(0);
            $table->integer('buffer')->default(0);
            $table->integer('kebutuhan');
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->timestamps();

            $table->unique(['rko_id', 'obat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rko_item');
    }
};
