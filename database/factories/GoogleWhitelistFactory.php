<?php

namespace Database\Factories;

use App\Models\GoogleWhitelist;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoogleWhitelist>
 */
class GoogleWhitelistFactory extends Factory
{
    protected $model = GoogleWhitelist::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'disetujui_oleh' => User::factory(),
            'disetujui_at' => now(),
            'aktif' => true,
        ];
    }

    public function menunggu(): static
    {
        return $this->state(fn (array $attributes): array => [
            'disetujui_oleh' => null,
            'disetujui_at' => null,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['aktif' => false]);
    }
}
