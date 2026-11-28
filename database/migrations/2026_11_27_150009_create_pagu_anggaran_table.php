<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagu_anggaran', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->smallInteger('periode');
            $table->string('sumber_dana', 20);
            $table->decimal('nilai', 18, 2);
            $table->string('status', 20)->default('draf');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['fasilitas_id', 'periode', 'sumber_dana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagu_anggaran');
    }
};
