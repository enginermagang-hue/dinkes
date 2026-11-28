<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan pada tabel users bawaan Laravel, memetakan kebutuhan
 * DATA-MODEL.md bagian 7.2 (pengguna) ke model User standar agar tetap
 * kompatibel dengan Spatie Permission, auth bawaan, dan audit log.
 * Tabel 'peran' dan 'pengguna_peran' dari dokumen digantikan tabel Spatie.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->unique()->nullable()->after('name');
            $table->string('status', 20)->default('aktif')->after('password');
            $table->text('two_factor_secret')->nullable()->after('status');
            $table->boolean('two_factor_aktif')->default(false)->after('two_factor_secret');
            $table->foreignId('fasilitas_utama_id')->nullable()->after('two_factor_aktif')->constrained('fasilitas')->nullOnDelete();
            $table->dateTime('last_login_at')->nullable()->after('fasilitas_utama_id');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('fasilitas_utama_id');
            $table->dropColumn([
                'username',
                'status',
                'two_factor_secret',
                'two_factor_aktif',
                'last_login_at',
                'last_login_ip',
            ]);
        });
    }
};
