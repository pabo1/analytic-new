<?php

namespace Database\Factories;

use App\Enums\ConsumptionPeriodType;
use App\Models\DimProduct;
use App\Models\FactConsumptionPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FactConsumptionPeriod>
 */
class FactConsumptionPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => DimProduct::factory(),
            'period_type' => ConsumptionPeriodType::Current,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
            'avg_daily_qty' => $this->faker->randomFloat(3, 0, 20),
        ];
    }

    /**
     * Период "текущий".
     */
    public function current(): static
    {
        return $this->state(fn () => [
            'period_type' => ConsumptionPeriodType::Current,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
        ]);
    }

    /**
     * Период "последний полный месяц".
     */
    public function lastMonth(): static
    {
        return $this->state(fn () => [
            'period_type' => ConsumptionPeriodType::LastMonth,
            'period_start' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'period_end' => now()->subMonthNoOverflow()->endOfMonth()->toDateString(),
        ]);
    }
}
