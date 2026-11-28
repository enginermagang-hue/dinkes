<?php

namespace Database\Factories;

use App\Models\Formularium;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Formularium>
 */
class FormulariumFactory extends Factory
{
    protected $model = Formularium::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Formularium '.fake()->year(),
            'jenis_fasilitas' => Formularium::JENIS_PUSKESMAS,
            'berlaku_mulai' => now()->startOfYear()->toDateString(),
            'berlaku_sampai' => null,
            'aktif' => true,
        ];
    }

    public function rsud(): static
    {
        return $this->state(fn (array $attributes): array => ['jenis_fasilitas' => Formularium::JENIS_RSUD]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
