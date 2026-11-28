<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_anggaran', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pagu_anggaran_id')->constrained('pagu_anggaran')->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->decimal('nilai', 18, 2);
            $table->string('referensi', 100)->nullable();
            $table->date('tanggal');
            $table->foreignId('dicatat_oleh')->constrained('users');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['pagu_anggaran_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_anggaran');
    }
};
