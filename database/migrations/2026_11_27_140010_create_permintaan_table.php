<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->date('periode');
            $table->string('status', 20)->default('draf');
            $table->tinyInteger('prioritas')->default(3);
            $table->foreignId('diajukan_oleh')->constrained('users');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['fasilitas_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan');
    }
};
