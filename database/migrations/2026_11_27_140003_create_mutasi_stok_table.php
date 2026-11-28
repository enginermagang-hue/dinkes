<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buku besar pergerakan stok: append-only, hanya memiliki created_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lokasi_penyimpanan_id')->constrained('lokasi_penyimpanan');
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('batch_id')->nullable()->constrained('batch')->nullOnDelete();
            $table->dateTime('tanggal');
            $table->string('jenis', 30);
            $table->integer('jumlah');
            $table->integer('saldo_sebelum');
            $table->integer('saldo_sesudah');
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->string('sumber', 30);
            $table->unsignedBigInteger('sumber_id')->nullable();
            $table->unsignedBigInteger('sumber_item_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['lokasi_penyimpanan_id', 'obat_id', 'tanggal']);
            $table->index(['sumber', 'sumber_id']);
            $table->index('batch_id');
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
