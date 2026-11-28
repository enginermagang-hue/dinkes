<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Penerimaan;
use App\Models\PenerimaanItem;
use App\Models\PoItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PenerimaanItem>
 */
class PenerimaanItemFactory extends Factory
{
    protected $model = PenerimaanItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'penerimaan_id' => Penerimaan::factory(),
            'po_item_id' => PoItem::factory(),
            'obat_id' => Obat::factory(),
            'batch_id' => Batch::factory(),
            'jumlah' => fake()->numberBetween(1, 200),
            'jumlah_selisih' => 0,
            'catatan' => null,
        ];
    }

    public function berselisih(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jumlah_selisih' => fake()->numberBetween(1, 10),
            'catatan' => 'Kurang kirim dari supplier.',
        ]);
    }
}
