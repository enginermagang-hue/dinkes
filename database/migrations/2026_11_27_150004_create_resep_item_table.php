<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resep_id')->constrained('resep')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->integer('jumlah')->default(0);
            $table->string('dosis', 100)->nullable();
            $table->string('jenis', 20)->default('reguler');
            $table->string('racikan_nama', 100)->nullable();
            $table->json('racikan_komposisi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep_item');
    }
};
