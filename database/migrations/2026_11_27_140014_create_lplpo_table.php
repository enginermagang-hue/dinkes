<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lplpo', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('fasilitas_id')->constrained('fasilitas');
            $table->date('periode');
            $table->string('status', 20)->default('draf');
            $table->smallInteger('total_item')->default(0);
            $table->integer('total_diminta')->default(0);
            $table->integer('total_usul')->nullable();
            $table->integer('total_disetujui')->nullable();
            $table->foreignId('diajukan_oleh')->constrained('users');
            $table->dateTime('tanggal_ajukan')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('tanggal_setujui')->nullable();
            $table->text('catatan_dinkes')->nullable();
            $table->timestamps();

            $table->unique(['fasilitas_id', 'periode']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lplpo');
    }
};
