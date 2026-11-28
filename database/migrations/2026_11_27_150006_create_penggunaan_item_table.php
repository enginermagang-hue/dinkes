<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggunaan_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penggunaan_id')->constrained('penggunaan')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('batch_id')->nullable()->constrained('batch')->nullOnDelete();
            $table->integer('jumlah');
            $table->string('dosis', 50)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan_item');
    }
};
