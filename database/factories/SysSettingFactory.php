<?php

namespace Database\Factories;

use App\Models\SysSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SysSetting>
 */
class SysSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => $this->faker->unique()->slug(2, false),
            'value' => (string) $this->faker->numberBetween(1, 100),
            'type' => 'integer',
            'group' => $this->faker->randomElement(['abc', 'logistics', 'scenario']),
            'label' => $this->faker->sentence(3),
            'description' => $this->faker->sentence(),
        ];
    }
}
