<?php

namespace Database\Factories;

use App\Models\Kontrak;
use App\Models\LokasiPenyimpanan;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    protected $model = PurchaseOrder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'PO'.fake()->unique()->numerify('######'),
            'kontrak_id' => Kontrak::factory(),
            'supplier_id' => Supplier::factory(),
            'lokasi_tujuan_id' => LokasiPenyimpanan::factory(),
            'tanggal' => now()->toDateString(),
            'status' => PurchaseOrder::STATUS_DRAF,
            'total' => fake()->randomFloat(2, 1000000, 100000000),
            'dibuat_oleh' => User::factory(),
        ];
    }

    public function disetujui(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => PurchaseOrder::STATUS_DISETUJUI]);
    }

    public function diterima(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => PurchaseOrder::STATUS_DITERIMA]);
    }
}
