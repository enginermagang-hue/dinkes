<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('kontrak_id')->nullable()->constrained('kontrak')->nullOnDelete();
            $table->foreignId('supplier_id')->constrained('supplier');
            $table->foreignId('lokasi_tujuan_id')->constrained('lokasi_penyimpanan');
            $table->date('tanggal');
            $table->string('status', 20)->default('draf');
            $table->decimal('total', 18, 2)->default(0);
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();

            $table->index(['supplier_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order');
    }
};
