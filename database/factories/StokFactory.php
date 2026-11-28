<?php

namespace Database\Factories;

use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\Stok;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stok>
 */
class StokFactory extends Factory
{
    protected $model = Stok::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory(),
            'obat_id' => Obat::factory(),
            'jumlah' => fake()->numberBetween(0, 1000),
            'stok_min' => 50,
            'stok_max' => 2000,
            'rop' => 100,
            'safety_stock' => 75,
            'lokasi_rak' => fake()->randomElement(['A-01', 'B-02', 'C-03']),
            'terakhir_mutasi_at' => now(),
        ];
    }

    public function kosong(): static
    {
        return $this->state(fn (array $attributes): array => ['jumlah' => 0]);
    }

    public function menipis(): static
    {
        return $this->state(fn (array $attributes): array => ['jumlah' => 25, 'stok_min' => 50]);
    }
}
