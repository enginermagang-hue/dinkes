<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formularium_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('formularium_id')->constrained('formularium')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->boolean('wajib')->default(false);
            $table->timestamps();

            $table->unique(['formularium_id', 'obat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formularium_item');
    }
};
