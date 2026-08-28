<?php

namespace Tests\Feature;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use App\Models\DimProduct;
use App\Services\Nlq\Data\NlqQueryPlan;
use App\Services\Nlq\NlqQueryExecutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NlqQueryExecutorTest extends TestCase
{
    use RefreshDatabase;

    private NlqQueryExecutor $executor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->executor = new NlqQueryExecutor;
    }

    public function test_it_returns_empty_result_without_any_calculated_forecast(): void
    {
        $result = $this->executor->execute(new NlqQueryPlan);

        $this->assertCount(0, $result->rows);
        $this->assertSame([], $result->chartLabels);
    }

    public function test_it_filters_latest_results_by_status(): void
    {
        $urgent = DimProduct::factory()->groupA()->create(['name' => 'Rattan pepper']);
        $urgent->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::Urgent]);

        $canWait = DimProduct::factory()->groupC()->create(['name' => 'Соль']);
        $canWait->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::CanWait]);

        $result = $this->executor->execute(new NlqQueryPlan(status: StockStatus::Urgent->value));

        $this->assertCount(1, $result->rows);
        $this->assertSame('Rattan pepper', $result->rows->first()->product->name);
    }

    public function test_it_filters_by_abc_group_through_product_relation(): void
    {
        $groupA = DimProduct::factory()->groupA()->create();
        $groupA->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::CanWait]);

        $groupC = DimProduct::factory()->groupC()->create();
        $groupC->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::CanWait]);

        $result = $this->executor->execute(new NlqQueryPlan(abcGroup: 'A'));

        $this->assertCount(1, $result->rows);
        $this->assertSame('A', $result->rows->first()->product->abc_group);
    }

    public function test_it_filters_by_logistician(): void
    {
        $product = DimProduct::factory()->groupA()->create();
        $product->forecastResults()->create([
            'calculated_at' => now(),
            'status' => StockStatus::Urgent,
            'logistician' => Logistician::Olya,
        ]);

        $other = DimProduct::factory()->groupC()->create();
        $other->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::CanWait]);

        $result = $this->executor->execute(new NlqQueryPlan(logistician: Logistician::Olya->value));

        $this->assertCount(1, $result->rows);
    }

    public function test_group_by_status_produces_chart_labels_and_counts(): void
    {
        $a = DimProduct::factory()->groupA()->create();
        $a->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::Urgent]);

        $b = DimProduct::factory()->groupB()->create();
        $b->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::Urgent]);

        $c = DimProduct::factory()->groupC()->create();
        $c->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::CanWait]);

        $result = $this->executor->execute(new NlqQueryPlan(groupBy: 'status', chartType: 'bar'));

        $this->assertSame('bar', $result->chartType);
        $this->assertSame(
            [StockStatus::Urgent->label(), StockStatus::CanWait->label()],
            $result->chartLabels
        );
        $this->assertSame([2, 1], $result->chartValues);
    }

    public function test_group_by_logistician_labels_unassigned_positions_clearly(): void
    {
        $routed = DimProduct::factory()->groupA()->create();
        $routed->forecastResults()->create([
            'calculated_at' => now(),
            'status' => StockStatus::Urgent,
            'logistician' => Logistician::Olya,
        ]);

        $notRouted = DimProduct::factory()->groupC()->create();
        $notRouted->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::CanWait]);

        $result = $this->executor->execute(new NlqQueryPlan(groupBy: 'logistician', chartType: 'pie'));

        $this->assertSame([Logistician::Olya->label(), 'Не требует доставки'], $result->chartLabels);
        $this->assertSame([1, 1], $result->chartValues);
    }

    public function test_chart_type_forced_to_table_without_group_by(): void
    {
        $result = $this->executor->execute(new NlqQueryPlan(groupBy: null, chartType: 'pie'));

        $this->assertSame('table', $result->chartType);
    }

    public function test_only_latest_calculation_run_is_considered(): void
    {
        $product = DimProduct::factory()->groupA()->create();
        $product->forecastResults()->create(['calculated_at' => now()->subDay(), 'status' => StockStatus::Urgent]);
        $product->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::CanWait]);

        $result = $this->executor->execute(new NlqQueryPlan);

        $this->assertCount(1, $result->rows);
        $this->assertSame(StockStatus::CanWait, $result->rows->first()->status);
    }
}
