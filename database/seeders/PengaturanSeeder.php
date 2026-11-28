<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use App\Services\Pengaturan\PengaturanService;
use Illuminate\Database\Seeder;

/**
 * Nilai awal pengaturan global. Memakai firstOrCreate agar tidak menimpa
 * perubahan yang sudah dilakukan administrator.
 */
class PengaturanSeeder extends Seeder
{
    public function run(): void
    {
        Pengaturan::query()->firstOrCreate(
            ['kunci' => PengaturanService::KUNCI_PER_HALAMAN],
            ['nilai' => (string) PengaturanService::PER_HALAMAN_DEFAULT]
        );
    }
}
