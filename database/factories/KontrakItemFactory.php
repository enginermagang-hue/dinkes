<?php

namespace Database\Factories;

use App\Models\Kontrak;
use App\Models\KontrakItem;
use App\Models\Obat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KontrakItem>
 */
class KontrakItemFactory extends Factory
{
    protected $model = KontrakItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kontrak_id' => Kontrak::factory(),
            'obat_id' => Obat::factory(),
            'jumlah' => fake()->numberBetween(10, 1000),
            'harga_satuan' => fake()->randomFloat(2, 500, 50000),
        ];
    }
}
