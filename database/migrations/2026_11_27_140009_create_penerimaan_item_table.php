<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan_item', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('penerimaan')->cascadeOnDelete();
            $table->foreignId('po_item_id')->constrained('po_item');
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('batch_id')->nullable()->constrained('batch')->nullOnDelete();
            $table->integer('jumlah');
            $table->integer('jumlah_selisih')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['penerimaan_id', 'obat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_item');
    }
};
