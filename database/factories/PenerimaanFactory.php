<?php

namespace Database\Factories;

use App\Models\LokasiPenyimpanan;
use App\Models\Penerimaan;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penerimaan>
 */
class PenerimaanFactory extends Factory
{
    protected $model = Penerimaan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'TRM'.fake()->unique()->numerify('######'),
            'purchase_order_id' => PurchaseOrder::factory(),
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory(),
            'supplier_id' => Supplier::factory(),
            'tanggal' => now()->toDateString(),
            'nomor_surat_jalan' => 'SJ'.fake()->numerify('#####'),
            'status' => Penerimaan::STATUS_DRAF,
            'diterima_oleh' => User::factory(),
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Penerimaan::STATUS_SELESAI]);
    }

    public function adaSelisih(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Penerimaan::STATUS_SELISIH]);
    }
}
