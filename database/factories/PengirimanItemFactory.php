<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Pengiriman;
use App\Models\PengirimanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengirimanItem>
 */
class PengirimanItemFactory extends Factory
{
    protected $model = PengirimanItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pengiriman_id' => Pengiriman::factory(),
            'obat_id' => Obat::factory(),
            'batch_id' => Batch::factory(),
            'jumlah' => fake()->numberBetween(1, 200),
            'jumlah_diterima' => null,
            'selisih' => 0,
        ];
    }

    public function diterima(): static
    {
        return $this->afterMaking(function (PengirimanItem $item): void {
            $item->jumlah_diterima = $item->jumlah;
            $item->selisih = 0;
        });
    }

    public function selisih(): static
    {
        return $this->afterMaking(function (PengirimanItem $item): void {
            $item->jumlah_diterima = max(0, (int) $item->jumlah - 2);
            $item->selisih = 2;
        });
    }
}
