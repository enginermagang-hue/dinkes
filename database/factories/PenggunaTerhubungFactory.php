<?php

namespace Database\Factories;

use App\Models\PenggunaTerhubung;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PenggunaTerhubung>
 */
class PenggunaTerhubungFactory extends Factory
{
    protected $model = PenggunaTerhubung::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => PenggunaTerhubung::PROVIDER_GOOGLE,
            'provider_user_id' => fake()->unique()->numerify('##################'),
            'email_provider' => fake()->unique()->safeEmail(),
            'aktif' => true,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
