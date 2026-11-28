<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemusnahan_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pemusnahan_id')->constrained('pemusnahan')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('batch_id')->nullable()->constrained('batch')->nullOnDelete();
            $table->integer('jumlah')->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemusnahan_item');
    }
};
