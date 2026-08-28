<?php

namespace Tests\Feature;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use App\Models\DimProduct;
use App\Models\FactForecastResult;
use Database\Seeders\SysSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculateForecastCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SysSettingSeeder::class);
    }

    public function test_it_persists_forecast_results_for_active_products(): void
    {
        $urgent = DimProduct::factory()->groupA()->create();
        $urgent->stockBalances()->create(['snapshot_date' => now(), 'stock_current' => 50, 'stock_in_transit' => 0]);
        $urgent->consumptionPeriods()->create(['period_type' => 'current', 'period_start' => now()->startOfMonth(), 'period_end' => now(), 'avg_daily_qty' => 5]);
        $urgent->consumptionPeriods()->create(['period_type' => 'last_month', 'period_start' => now()->subMonthNoOverflow()->startOfMonth(), 'period_end' => now()->subMonthNoOverflow()->endOfMonth(), 'avg_daily_qty' => 5]);

        $manualOnly = DimProduct::factory()->manualOnly()->create();
        $inactive = DimProduct::factory()->create(['is_active' => false]);

        $this->artisan('forecast:calculate')->assertExitCode(0);

        $this->assertDatabaseHas('fact_forecast_results', [
            'product_id' => $urgent->id,
            'status' => StockStatus::Urgent->value,
            'logistician' => Logistician::Olya->value,
        ]);

        $this->assertDatabaseHas('fact_forecast_results', [
            'product_id' => $manualOnly->id,
            'status' => StockStatus::ManualOnly->value,
            'logistician' => null,
        ]);

        $this->assertDatabaseMissing('fact_forecast_results', [
            'product_id' => $inactive->id,
        ]);
    }

    public function test_rerunning_updates_existing_result_instead_of_duplicating(): void
    {
        $product = DimProduct::factory()->create();
        $product->stockBalances()->create(['snapshot_date' => now(), 'stock_current' => 1000, 'stock_in_transit' => 0]);
        $product->consumptionPeriods()->create(['period_type' => 'current', 'period_start' => now()->startOfMonth(), 'period_end' => now(), 'avg_daily_qty' => 5]);
        $product->consumptionPeriods()->create(['period_type' => 'last_month', 'period_start' => now()->subMonthNoOverflow()->startOfMonth(), 'period_end' => now()->subMonthNoOverflow()->endOfMonth(), 'avg_daily_qty' => 5]);

        $this->artisan('forecast:calculate')->assertExitCode(0);
        $this->artisan('forecast:calculate')->assertExitCode(0);

        $this->assertSame(1, FactForecastResult::where('product_id', $product->id)->count());
    }
}
