<?php

namespace Database\Factories;

use App\Models\DimProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DimProduct>
 */
class DimProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'iiko_id' => Str::uuid()->toString(),
            'name' => $this->faker->words(3, true),
            'article' => $this->faker->unique()->numerify('SKU-#####'),
            'unit' => $this->faker->randomElement(['кг', 'л', 'шт']),
            'abc_group' => $this->faker->randomElement(['A', 'B', 'C']),
            'is_manual_only' => false,
            'is_active' => true,
        ];
    }

    /**
     * Позиция группы A (Критические).
     */
    public function groupA(): static
    {
        return $this->state(fn () => ['abc_group' => 'A']);
    }

    /**
     * Позиция группы B (Важные).
     */
    public function groupB(): static
    {
        return $this->state(fn () => ['abc_group' => 'B']);
    }

    /**
     * Позиция группы C (Вспомогательные).
     */
    public function groupC(): static
    {
        return $this->state(fn () => ['abc_group' => 'C']);
    }

    /**
     * Позиция со статусом "НЕ ЗАКУПАТЬ" (MANUAL_ONLY).
     */
    public function manualOnly(): static
    {
        return $this->state(fn () => ['is_manual_only' => true]);
    }
}
