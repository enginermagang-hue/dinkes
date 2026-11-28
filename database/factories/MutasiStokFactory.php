<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\LokasiPenyimpanan;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MutasiStok>
 */
class MutasiStokFactory extends Factory
{
    protected $model = MutasiStok::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sebelum = fake()->numberBetween(0, 500);
        $jumlah = fake()->numberBetween(1, 100);

        return [
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory(),
            'obat_id' => Obat::factory(),
            'batch_id' => Batch::factory(),
            'tanggal' => now(),
            'jenis' => MutasiStok::JENIS_MASUK,
            'jumlah' => $jumlah,
            'saldo_sebelum' => $sebelum,
            'saldo_sesudah' => $sebelum + $jumlah,
            'harga_satuan' => fake()->randomFloat(2, 500, 50000),
            'sumber' => 'penerimaan',
            'sumber_id' => 1,
            'sumber_item_id' => 1,
            'keterangan' => null,
            'dicatat_oleh' => User::factory(),
        ];
    }

    public function keluar(): static
    {
        return $this->state(function (array $attributes): array {
            $sebelum = fake()->numberBetween(50, 500);
            $jumlah = fake()->numberBetween(1, 50);

            return [
                'jenis' => MutasiStok::JENIS_KELUAR,
                'jumlah' => -$jumlah,
                'saldo_sebelum' => $sebelum,
                'saldo_sesudah' => $sebelum - $jumlah,
                'sumber' => 'penggunaan',
            ];
        });
    }

    public function penyesuaian(): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => MutasiStok::JENIS_PENYESUAIAN_TURUN,
            'batch_id' => null,
            'sumber' => 'opname',
        ]);
    }
}
