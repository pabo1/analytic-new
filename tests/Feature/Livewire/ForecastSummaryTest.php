<?php

namespace Tests\Feature\Livewire;

use App\Enums\Logistician;
use App\Enums\ScenarioType;
use App\Enums\StockStatus;
use App\Livewire\Dashboard\ForecastSummary;
use App\Models\DimProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ForecastSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_empty_state_without_calculations(): void
    {
        Livewire::test(ForecastSummary::class)
            ->assertSee('Нет данных расчёта');
    }

    public function test_it_lists_latest_results_with_status_and_logistician_counts(): void
    {
        $urgent = DimProduct::factory()->groupA()->create(['name' => 'Rattan pepper']);
        $urgent->forecastResults()->create([
            'calculated_at' => now(),
            'scenario' => ScenarioType::Safe,
            'd_final' => 5.5,
            'days_of_supply' => 9.09,
            'target_stock_days' => 90,
            'status' => StockStatus::Urgent,
            'logistician' => Logistician::Olya,
        ]);

        $canWait = DimProduct::factory()->groupC()->create(['name' => 'Соль']);
        $canWait->forecastResults()->create([
            'calculated_at' => now(),
            'scenario' => ScenarioType::Safe,
            'd_final' => 5.5,
            'days_of_supply' => 181.8,
            'target_stock_days' => 60,
            'status' => StockStatus::CanWait,
            'logistician' => null,
        ]);

        Livewire::test(ForecastSummary::class)
            ->assertSee('Rattan pepper')
            ->assertSee('Соль')
            ->assertSee('Оля');
    }

    public function test_it_filters_results_by_status(): void
    {
        $urgent = DimProduct::factory()->groupA()->create(['name' => 'Rattan pepper']);
        $urgent->forecastResults()->create([
            'calculated_at' => now(),
            'status' => StockStatus::Urgent,
            'logistician' => Logistician::Olya,
        ]);

        $canWait = DimProduct::factory()->groupC()->create(['name' => 'Соль']);
        $canWait->forecastResults()->create([
            'calculated_at' => now(),
            'status' => StockStatus::CanWait,
        ]);

        Livewire::test(ForecastSummary::class)
            ->set('status', StockStatus::Urgent->value)
            ->assertSee('Rattan pepper')
            ->assertDontSee('Соль');
    }
}
