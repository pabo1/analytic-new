<?php

namespace Tests\Feature;

use App\Enums\Logistician;
use App\Enums\ScenarioType;
use App\Enums\StockStatus;
use App\Models\DimProduct;
use App\Services\Forecast\Data\ForecastResult;
use App\Services\Forecast\LogisticsRouterService;
use Database\Seeders\SysSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogisticsRouterServiceTest extends TestCase
{
    use RefreshDatabase;

    private LogisticsRouterService $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SysSettingSeeder::class);
        $this->router = new LogisticsRouterService;
    }

    public function test_no_routing_for_can_wait_status(): void
    {
        $product = DimProduct::factory()->groupC()->create();
        $result = new ForecastResult(status: StockStatus::CanWait, daysOfSupply: 200.0);

        $this->assertNull($this->router->assign($product, $result));
    }

    public function test_no_routing_for_manual_only_status(): void
    {
        $product = DimProduct::factory()->manualOnly()->create();
        $result = new ForecastResult(status: StockStatus::ManualOnly);

        $this->assertNull($this->router->assign($product, $result));
    }

    public function test_group_a_always_routed_to_olya(): void
    {
        $product = DimProduct::factory()->groupA()->create();
        // Даже с большим запасом (было бы достаточно для Валерия) — группа A всегда идёт к Оле.
        $result = new ForecastResult(status: StockStatus::Prepare, daysOfSupply: 100.0);

        $this->assertSame(Logistician::Olya, $this->router->assign($product, $result));
    }

    public function test_urgent_status_always_routed_to_olya_regardless_of_group(): void
    {
        $product = DimProduct::factory()->groupC()->create();
        $result = new ForecastResult(status: StockStatus::Urgent, daysOfSupply: 10.0);

        $this->assertSame(Logistician::Olya, $this->router->assign($product, $result));
    }

    public function test_non_a_group_with_enough_buffer_routed_to_valeriy(): void
    {
        $product = DimProduct::factory()->groupB()->create();
        // Days_of_Supply 95 ≥ срок Валерия (90) — можно отложить без риска ухода в минус.
        $result = new ForecastResult(status: StockStatus::Prepare, daysOfSupply: 95.0, scenario: ScenarioType::Safe);

        $this->assertSame(Logistician::Valeriy, $this->router->assign($product, $result));
    }

    public function test_non_a_group_without_enough_buffer_routed_to_olya(): void
    {
        $product = DimProduct::factory()->groupB()->create();
        // Days_of_Supply 70 < срок Валерия (90) — не хватит, если выбрать медленный канал.
        $result = new ForecastResult(status: StockStatus::OrderNow, daysOfSupply: 70.0);

        $this->assertSame(Logistician::Olya, $this->router->assign($product, $result));
    }
}
