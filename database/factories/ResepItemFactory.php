<?php

namespace Database\Factories;

use App\Models\Obat;
use App\Models\Resep;
use App\Models\ResepItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResepItem>
 */
class ResepItemFactory extends Factory
{
    protected $model = ResepItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'resep_id' => Resep::factory(),
            'obat_id' => Obat::factory(),
            'jumlah' => fake()->numberBetween(1, 60),
            'dosis' => '3 x 1 sesudah makan',
            'jenis' => ResepItem::JENIS_REGULER,
            'racikan_nama' => null,
            'racikan_komposisi' => null,
        ];
    }

    public function racikan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => ResepItem::JENIS_RACIKAN,
            'racikan_nama' => 'Puyer Batuk',
            'racikan_komposisi' => [
                ['nama' => 'Parasetamol', 'jumlah' => 500],
                ['nama' => 'CTM', 'jumlah' => 4],
            ],
        ]);
    }
}
