<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antrean sinkronisasi mode luring: hanya memiliki created_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_queue', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->string('perangkat_id', 100)->nullable();
            $table->string('entitas', 50);
            $table->string('entitas_id', 50)->nullable();
            $table->string('aksi', 20);
            $table->json('payload');
            $table->string('status', 20)->default('tertunda');
            $table->smallInteger('percobaan')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pengguna_id', 'status']);
            $table->index(['entitas', 'entitas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_queue');
    }
};
