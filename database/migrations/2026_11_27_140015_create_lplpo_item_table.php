<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lplpo_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lplpo_id')->constrained('lplpo')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat');
            $table->integer('stok_awal')->default(0);
            $table->integer('penerimaan')->default(0);
            $table->integer('persediaan')->default(0);
            $table->integer('jumlah_pakai')->default(0);
            $table->integer('stok_akhir')->default(0);
            $table->integer('jumlah_minta')->default(0);
            $table->integer('jumlah_usul')->nullable();
            $table->integer('jumlah_disetujui')->nullable();
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->decimal('nilai_permintaan', 18, 2)->nullable();
            $table->string('alasan_pengurangan', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['lplpo_id', 'obat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lplpo_item');
    }
};
