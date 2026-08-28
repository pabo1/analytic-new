<?php

namespace Database\Factories;

use App\Models\DimProduct;
use App\Models\FactStockBalance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FactStockBalance>
 */
class FactStockBalanceFactory extends Factory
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
            'snapshot_date' => now()->toDateString(),
            'stock_current' => $this->faker->randomFloat(3, 0, 500),
            'stock_in_transit' => $this->faker->randomFloat(3, 0, 100),
        ];
    }
}
