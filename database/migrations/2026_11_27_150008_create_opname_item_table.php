<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opname_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('opname_id')->constrained('opname')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('batch_id')->nullable()->constrained('batch')->nullOnDelete();
            $table->integer('stok_sistem');
            $table->integer('stok_fisik');
            $table->integer('selisih')->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opname_item');
    }
};
