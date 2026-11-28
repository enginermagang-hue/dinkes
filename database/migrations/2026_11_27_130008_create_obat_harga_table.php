<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obat_harga', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('obat_id')->constrained('obat');
            $table->foreignId('supplier_id')->nullable()->constrained('supplier')->nullOnDelete();
            $table->string('sumber', 20);
            $table->decimal('harga', 15, 2);
            $table->foreignId('satuan_id')->constrained('satuan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['obat_id', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obat_harga');
    }
};
