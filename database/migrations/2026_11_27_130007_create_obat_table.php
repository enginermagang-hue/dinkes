<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obat', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama_generik', 150);
            $table->string('nama_merek', 150)->nullable();
            $table->foreignId('kategori_obat_id')->nullable()->constrained('kategori_obat')->nullOnDelete();
            $table->foreignId('satuan_id')->constrained('satuan');
            $table->string('bentuk_sediaan', 50);
            $table->string('kekuatan', 50)->nullable();
            $table->string('golongan', 30);
            $table->string('nomor_izin_edar', 50)->nullable();
            $table->integer('konversi_kemasan')->default(1);
            $table->string('satuan_kemasan', 30)->nullable();
            $table->string('kondisi_simpan', 50)->nullable();
            $table->smallInteger('lead_time_hari')->default(7);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('golongan');
            $table->index('kategori_obat_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obat');
    }
};
