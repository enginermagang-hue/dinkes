<?php

namespace Database\Factories;

use App\Models\LokasiPenyimpanan;
use App\Models\Opname;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Opname>
 */
class OpnameFactory extends Factory
{
    protected $model = Opname::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'OPN'.fake()->unique()->numerify('######'),
            'lokasi_penyimpanan_id' => LokasiPenyimpanan::factory(),
            'tanggal' => now()->toDateString(),
            'status' => Opname::STATUS_BERJALAN,
            'petugas_id' => User::factory(),
            'disetujui_oleh' => null,
            'nilai_selisih' => null,
        ];
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Opname::STATUS_SELESAI,
            'disetujui_oleh' => User::factory(),
            'nilai_selisih' => fake()->randomFloat(2, -500000, 500000),
        ]);
    }
}
