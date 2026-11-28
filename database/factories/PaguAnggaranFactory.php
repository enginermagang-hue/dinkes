<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\PaguAnggaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaguAnggaran>
 */
class PaguAnggaranFactory extends Factory
{
    protected $model = PaguAnggaran::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fasilitas_id' => Fasilitas::factory(),
            'periode' => (int) now()->year,
            'sumber_dana' => PaguAnggaran::SUMBER_APBD,
            'nilai' => fake()->randomFloat(2, 50000000, 2000000000),
            'status' => PaguAnggaran::STATUS_DRAF,
            'disetujui_oleh' => null,
        ];
    }

    public function aktif(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaguAnggaran::STATUS_AKTIF,
            'disetujui_oleh' => User::factory(),
        ]);
    }

    public function dak(): static
    {
        return $this->state(fn (array $attributes): array => ['sumber_dana' => PaguAnggaran::SUMBER_DAK]);
    }
}
