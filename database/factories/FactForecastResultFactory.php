<?php

namespace Database\Factories;

use App\Enums\ScenarioType;
use App\Enums\StockStatus;
use App\Models\DimProduct;
use App\Models\FactForecastResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FactForecastResult>
 */
class FactForecastResultFactory extends Factory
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
            'calculated_at' => now()->toDateString(),
            'scenario' => ScenarioType::Safe,
            'd_final' => $this->faker->randomFloat(4, 1, 20),
            'days_of_supply' => $this->faker->randomFloat(2, 1, 150),
            'target_stock_days' => 90,
            'status' => StockStatus::CanWait,
            'logistician' => null,
        ];
    }
}
