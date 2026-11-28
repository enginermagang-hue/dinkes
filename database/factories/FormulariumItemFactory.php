<?php

namespace Database\Factories;

use App\Models\Formularium;
use App\Models\FormulariumItem;
use App\Models\Obat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormulariumItem>
 */
class FormulariumItemFactory extends Factory
{
    protected $model = FormulariumItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formularium_id' => Formularium::factory(),
            'obat_id' => Obat::factory(),
            'wajib' => false,
        ];
    }

    public function wajib(): static
    {
        return $this->state(fn (array $attributes): array => ['wajib' => true]);
    }
}
