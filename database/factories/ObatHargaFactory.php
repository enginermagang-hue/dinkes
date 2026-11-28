<?php

namespace Database\Factories;

use App\Models\Obat;
use App\Models\ObatHarga;
use App\Models\Satuan;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ObatHarga>
 */
class ObatHargaFactory extends Factory
{
    protected $model = ObatHarga::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obat_id' => Obat::factory(),
            'supplier_id' => Supplier::factory(),
            'sumber' => ObatHarga::SUMBER_E_KATALOG,
            'harga' => fake()->randomFloat(2, 500, 250000),
            'satuan_id' => Satuan::factory(),
            'tanggal_mulai' => now()->subMonths(3)->toDateString(),
            'tanggal_selesai' => null,
            'aktif' => true,
        ];
    }

    public function kontrak(): static
    {
        return $this->state(fn (array $attributes): array => ['sumber' => ObatHarga::SUMBER_KONTRAK]);
    }

    public function pasar(): static
    {
        return $this->state(fn (array $attributes): array => ['sumber' => ObatHarga::SUMBER_PASAR]);
    }

    public function berakhir(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);
    }
}
