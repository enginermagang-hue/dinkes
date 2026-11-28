<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fasilitas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('fasilitas')->nullOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->string('jenis', 20);
            $table->text('alamat')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('kepala_nama', 100)->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();

            $table->index('parent_id');
            $table->index('jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fasilitas');
    }
};
