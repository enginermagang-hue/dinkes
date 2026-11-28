<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Obat;
use App\Models\Opname;
use App\Models\OpnameItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OpnameItem>
 */
class OpnameItemFactory extends Factory
{
    protected $model = OpnameItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sistem = fake()->numberBetween(0, 300);

        return [
            'opname_id' => Opname::factory(),
            'obat_id' => Obat::factory(),
            'batch_id' => Batch::factory(),
            'stok_sistem' => $sistem,
            'stok_fisik' => $sistem,
            'selisih' => 0,
            'keterangan' => null,
        ];
    }

    public function kurang(): static
    {
        return $this->afterMaking(function (OpnameItem $item): void {
            $item->stok_fisik = max(0, (int) $item->stok_sistem - 3);
            $item->selisih = -3;
            $item->keterangan = 'Selisih hitung fisik.';
        });
    }
}
