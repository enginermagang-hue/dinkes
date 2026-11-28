<?php

namespace Database\Factories;

use App\Models\Obat;
use App\Models\PoItem;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PoItem>
 */
class PoItemFactory extends Factory
{
    protected $model = PoItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jumlah = fake()->numberBetween(10, 500);

        return [
            'purchase_order_id' => PurchaseOrder::factory(),
            'obat_id' => Obat::factory(),
            'jumlah' => $jumlah,
            'harga_satuan' => fake()->randomFloat(2, 500, 50000),
            'jumlah_diterima' => 0,
        ];
    }

    public function diterimaPenuh(): static
    {
        return $this->afterMaking(function (PoItem $item): void {
            $item->jumlah_diterima = $item->jumlah;
        });
    }

    public function diterimaSebagian(): static
    {
        return $this->afterMaking(function (PoItem $item): void {
            $item->jumlah_diterima = intdiv((int) $item->jumlah, 2);
        });
    }
}
