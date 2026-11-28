<?php

namespace Database\Factories;

use App\Models\Pengaturan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengaturan>
 */
class PengaturanFactory extends Factory
{
    protected $model = Pengaturan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kunci' => fake()->unique()->slug(2),
            'nilai' => '10',
            'diperbarui_oleh' => null,
        ];
    }
}
