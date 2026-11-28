<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Urutan penting: peran dulu agar RBAC siap, lalu master data,
     * terakhir pengguna yang merujuk fasilitas dan peran.
     * StokSeeder hanya berjalan di luar produksi.
     */
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            PengaturanSeeder::class,
            MasterDataSeeder::class,
            PenggunaSeeder::class,
            StokSeeder::class,
        ]);
    }
}
