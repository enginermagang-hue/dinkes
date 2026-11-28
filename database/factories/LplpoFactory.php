<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Lplpo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lplpo>
 */
class LplpoFactory extends Factory
{
    protected $model = Lplpo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => 'LPL'.fake()->unique()->numerify('######'),
            'fasilitas_id' => Fasilitas::factory(),
            'periode' => now()->startOfMonth()->toDateString(),
            'status' => Lplpo::STATUS_DRAF,
            'total_item' => 0,
            'total_diminta' => 0,
            'total_usul' => null,
            'total_disetujui' => null,
            'diajukan_oleh' => User::factory(),
            'tanggal_ajukan' => null,
            'disetujui_oleh' => null,
            'tanggal_setujui' => null,
            'catatan_dinkes' => null,
        ];
    }

    public function diajukan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Lplpo::STATUS_DIAJUKAN,
            'tanggal_ajukan' => now(),
        ]);
    }

    public function disetujui(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Lplpo::STATUS_DISETUJUI,
            'tanggal_ajukan' => now()->subDay(),
            'disetujui_oleh' => User::factory(),
            'tanggal_setujui' => now(),
        ]);
    }
}
