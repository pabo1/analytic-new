<?php

namespace Tests\Feature;

use App\Enums\ScenarioType;
use App\Enums\StockStatus;
use App\Models\DimProduct;
use App\Models\SysSetting;
use App\Services\Forecast\ForecastCalculationService;
use Database\Seeders\SysSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForecastCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ForecastCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SysSettingSeeder::class);
        $this->service = new ForecastCalculationService;
    }

    public function test_manual_only_product_short_circuits_to_manual_only_status(): void
    {
        $product = DimProduct::factory()->manualOnly()->create();

        $result = $this->service->calculate($product);

        $this->assertSame(StockStatus::ManualOnly, $result->status);
        $this->assertNull($result->dFinal);
        $this->assertNull($result->daysOfSupply);
    }

    public function test_missing_statistics_results_in_manual_review(): void
    {
        $product = DimProduct::factory()->create();

        $result = $this->service->calculate($product);

        $this->assertSame(StockStatus::ManualReview, $result->status);
    }

    public function test_zero_consumption_results_in_manual_review(): void
    {
        $product = DimProduct::factory()->create();
        $product->stockBalances()->create(['snapshot_date' => now(), 'stock_current' => 100, 'stock_in_transit' => 0]);
        $product->consumptionPeriods()->create(['period_type' => 'current', 'period_start' => now()->startOfMonth(), 'period_end' => now(), 'avg_daily_qty' => 0]);
        $product->consumptionPeriods()->create(['period_type' => 'last_month', 'period_start' => now()->subMonthNoOverflow()->startOfMonth(), 'period_end' => now()->subMonthNoOverflow()->endOfMonth(), 'avg_daily_qty' => 0]);

        $result = $this->service->calculate($product);

        $this->assertSame(StockStatus::ManualReview, $result->status);
    }

    /**
     * Safe (Активный): D_base = max(current, last_month). D_final = D_base × 1.0 × 1.10 (сезонный).
     * X = 5, D_final = 5.5. Days_of_Supply = 50 / 5.5 ≈ 9.09 ≤ 62 (Оля) → СРОЧНО.
     */
    public function test_safe_scenario_urgent_status(): void
    {
        $product = DimProduct::factory()->groupA()->create();
        $this->seedStockAndConsumption($product, stockCurrent: 50, stockInTransit: 0, avgDailyQty: 5);

        $result = $this->service->calculate($product);

        $this->assertSame(ScenarioType::Safe, $result->scenario);
        $this->assertEqualsWithDelta(5.5, $result->dFinal, 0.0001);
        $this->assertEqualsWithDelta(9.0909, $result->daysOfSupply, 0.001);
        $this->assertSame(StockStatus::Urgent, $result->status);
    }

    public function test_safe_scenario_order_now_status(): void
    {
        $product = DimProduct::factory()->groupB()->create();
        // Days_of_Supply = 400 / 5.5 ≈ 72.7 — между 62 (Оля) и 90 (Валерий).
        $this->seedStockAndConsumption($product, stockCurrent: 380, stockInTransit: 20, avgDailyQty: 5);

        $result = $this->service->calculate($product);

        $this->assertSame(StockStatus::OrderNow, $result->status);
    }

    public function test_safe_scenario_prepare_status(): void
    {
        $product = DimProduct::factory()->groupB()->create();
        // Days_of_Supply = 530 / 5.5 ≈ 96.4 — между 90 и 90+14=104.
        $this->seedStockAndConsumption($product, stockCurrent: 530, stockInTransit: 0, avgDailyQty: 5);

        $result = $this->service->calculate($product);

        $this->assertSame(StockStatus::Prepare, $result->status);
    }

    public function test_safe_scenario_can_wait_status(): void
    {
        $product = DimProduct::factory()->groupC()->create();
        // Days_of_Supply = 1000 / 5.5 ≈ 181.8 — выше 104.
        $this->seedStockAndConsumption($product, stockCurrent: 1000, stockInTransit: 0, avgDailyQty: 5);

        $result = $this->service->calculate($product);

        $this->assertSame(StockStatus::CanWait, $result->status);
    }

    public function test_minimal_scenario_applies_090_factor_to_base_average(): void
    {
        SysSetting::set('active_scenario', 'minimal');
        $product = DimProduct::factory()->create();
        // current=4, last_month=6 → base_avg = 4*0.5+6*0.5 = 5. minimal = 5*0.90=4.5. seasonal ×1.10 → 4.95.
        $this->seedStockAndConsumption($product, stockCurrent: 100, stockInTransit: 0, avgDailyQty: 4, avgDailyQtyLastMonth: 6);

        $result = $this->service->calculate($product);

        $this->assertEqualsWithDelta(4.95, $result->dFinal, 0.0001);
    }

    public function test_stress_scenario_applies_115_factor_to_base_max(): void
    {
        SysSetting::set('active_scenario', 'stress');
        $product = DimProduct::factory()->create();
        // current=4, last_month=6 → base_max = 6. stress = 6*1.15=6.9. seasonal ×1.10 → 7.59.
        $this->seedStockAndConsumption($product, stockCurrent: 100, stockInTransit: 0, avgDailyQty: 4, avgDailyQtyLastMonth: 6);

        $result = $this->service->calculate($product);

        $this->assertEqualsWithDelta(7.59, $result->dFinal, 0.0001);
    }

    private function seedStockAndConsumption(
        DimProduct $product,
        float $stockCurrent,
        float $stockInTransit,
        float $avgDailyQty,
        ?float $avgDailyQtyLastMonth = null,
    ): void {
        $product->stockBalances()->create([
            'snapshot_date' => now(),
            'stock_current' => $stockCurrent,
            'stock_in_transit' => $stockInTransit,
        ]);

        $product->consumptionPeriods()->create([
            'period_type' => 'current',
            'period_start' => now()->startOfMonth(),
            'period_end' => now(),
            'avg_daily_qty' => $avgDailyQty,
        ]);

        $product->consumptionPeriods()->create([
            'period_type' => 'last_month',
            'period_start' => now()->subMonthNoOverflow()->startOfMonth(),
            'period_end' => now()->subMonthNoOverflow()->endOfMonth(),
            'avg_daily_qty' => $avgDailyQtyLastMonth ?? $avgDailyQty,
        ]);
    }
}
