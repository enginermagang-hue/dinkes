<?php

namespace Database\Factories;

use App\Models\Obat;
use App\Models\Permintaan;
use App\Models\PermintaanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PermintaanItem>
 */
class PermintaanItemFactory extends Factory
{
    protected $model = PermintaanItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'permintaan_id' => Permintaan::factory(),
            'obat_id' => Obat::factory(),
            'jumlah_diminta' => fake()->numberBetween(10, 500),
            'jumlah_disetujui' => null,
            'catatan' => null,
        ];
    }

    public function disetujui(): static
    {
        return $this->afterMaking(function (PermintaanItem $item): void {
            $item->jumlah_disetujui = $item->jumlah_diminta;
        });
    }
}
