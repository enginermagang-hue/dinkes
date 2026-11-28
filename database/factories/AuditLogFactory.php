<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'aksi' => AuditLog::AKSI_UPDATE,
            'entitas' => 'obat',
            'entitas_id' => fake()->numberBetween(1, 100),
            'data_lama' => ['stok' => 10],
            'data_baru' => ['stok' => 7],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function login(): static
    {
        return $this->state(fn (array $attributes): array => [
            'aksi' => AuditLog::AKSI_LOGIN,
            'entitas' => 'users',
            'entitas_id' => null,
            'data_lama' => null,
            'data_baru' => null,
        ]);
    }

    public function olehSistem(): static
    {
        return $this->state(fn (array $attributes): array => ['user_id' => null]);
    }
}
