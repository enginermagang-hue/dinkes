<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'status' => 'aktif',
            'two_factor_aktif' => false,
            'fasilitas_utama_id' => null,
            'last_login_at' => null,
            'last_login_ip' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function terkunci(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'terkunci']);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'nonaktif']);
    }

    public function penuh(): static
    {
        return $this->state(fn (array $attributes): array => [
            'two_factor_secret' => 'rahasia-2fa',
            'two_factor_aktif' => true,
            'last_login_at' => now(),
            'last_login_ip' => fake()->ipv4(),
        ]);
    }
}
