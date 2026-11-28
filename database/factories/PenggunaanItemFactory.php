<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Penggunaan;
use App\Models\PenggunaanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PenggunaanItem>
 */
class PenggunaanItemFactory extends Factory
{
    protected $model = PenggunaanItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'penggunaan_id' => Penggunaan::factory(),
            'obat_id' => Obat::factory(),
            'batch_id' => Batch::factory(),
            'jumlah' => fake()->numberBetween(1, 50),
            'dosis' => '3 x 1',
            'keterangan' => null,
        ];
    }
}
