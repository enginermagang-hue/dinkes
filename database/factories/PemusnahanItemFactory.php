<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Pemusnahan;
use App\Models\PemusnahanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PemusnahanItem>
 */
class PemusnahanItemFactory extends Factory
{
    protected $model = PemusnahanItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pemusnahan_id' => Pemusnahan::factory(),
            'obat_id' => Obat::factory(),
            'batch_id' => Batch::factory(),
            'jumlah' => fake()->numberBetween(1, 100),
            'keterangan' => 'Kemasan rusak.',
        ];
    }
}
