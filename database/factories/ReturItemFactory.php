<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Retur;
use App\Models\ReturItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturItem>
 */
class ReturItemFactory extends Factory
{
    protected $model = ReturItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'retur_id' => Retur::factory(),
            'obat_id' => Obat::factory(),
            'batch_id' => Batch::factory(),
            'jumlah' => fake()->numberBetween(1, 100),
            'kondisi' => fake()->randomElement(['baik', 'rusak', 'kemasan terbuka']),
        ];
    }
}
