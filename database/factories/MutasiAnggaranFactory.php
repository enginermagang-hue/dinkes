<?php

namespace Database\Factories;

use App\Models\MutasiAnggaran;
use App\Models\PaguAnggaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MutasiAnggaran>
 */
class MutasiAnggaranFactory extends Factory
{
    protected $model = MutasiAnggaran::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pagu_anggaran_id' => PaguAnggaran::factory(),
            'jenis' => MutasiAnggaran::JENIS_KOMITMEN,
            'nilai' => fake()->randomFloat(2, 100000, 50000000),
            'referensi' => 'PO'.fake()->numerify('######'),
            'tanggal' => now()->toDateString(),
            'dicatat_oleh' => User::factory(),
            'keterangan' => null,
        ];
    }

    public function realisasi(): static
    {
        return $this->state(fn (array $attributes): array => ['jenis' => MutasiAnggaran::JENIS_REALISASI]);
    }

    public function realokasi(): static
    {
        return $this->state(fn (array $attributes): array => ['jenis' => MutasiAnggaran::JENIS_REALOKASI]);
    }
}
