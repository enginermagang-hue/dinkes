<?php

namespace Database\Factories;

use App\Models\Obat;
use App\Models\Rko;
use App\Models\RkoItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RkoItem>
 */
class RkoItemFactory extends Factory
{
    protected $model = RkoItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pemakaian = fake()->numberBetween(50, 500);
        $sisa = fake()->numberBetween(0, 200);
        $buffer = fake()->numberBetween(10, 100);

        return [
            'rko_id' => Rko::factory(),
            'obat_id' => Obat::factory(),
            'pemakaian_periode' => $pemakaian,
            'sisa_stok' => $sisa,
            'buffer' => $buffer,
            'kebutuhan' => max(0, $pemakaian + $buffer - $sisa),
            'harga_satuan' => fake()->randomFloat(2, 500, 50000),
        ];
    }
}
