<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_order');
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan');
            $table->foreignId('supplier_id')->constrained('supplier');
            $table->date('tanggal');
            $table->string('nomor_surat_jalan', 50)->nullable();
            $table->string('status', 20)->default('draf');
            $table->foreignId('diterima_oleh')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan');
    }
};
