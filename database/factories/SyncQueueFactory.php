<?php

namespace Database\Factories;

use App\Models\SyncQueue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyncQueue>
 */
class SyncQueueFactory extends Factory
{
    protected $model = SyncQueue::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pengguna_id' => User::factory(),
            'perangkat_id' => 'TABLET-'.fake()->numerify('##'),
            'entitas' => 'mutasi_stok',
            'entitas_id' => fake()->uuid(),
            'aksi' => SyncQueue::AKSI_CREATE,
            'payload' => [
                'obat_id' => fake()->numberBetween(1, 100),
                'jumlah' => fake()->numberBetween(1, 50),
                'client_uuid' => fake()->uuid(),
            ],
            'status' => SyncQueue::STATUS_TERTUNDA,
            'percobaan' => 0,
        ];
    }

    public function terkirim(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SyncQueue::STATUS_TERKIRIM]);
    }

    public function gagal(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncQueue::STATUS_GAGAL,
            'percobaan' => 3,
        ]);
    }
}
