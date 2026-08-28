<?php

namespace Tests\Feature;

use App\Enums\ConsumptionPeriodType;
use App\Models\DimProduct;
use App\Services\Iiko\Contracts\IikoDataSourceInterface;
use App\Services\Iiko\Data\ConsumptionPeriodDto;
use App\Services\Iiko\Data\NomenclatureItemDto;
use App\Services\Iiko\Data\StockBalanceDto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeIikoDataSource;
use Tests\TestCase;

class SyncIikoDataCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fails_clearly_when_no_data_source_is_configured(): void
    {
        $this->artisan('iiko:sync')
            ->expectsOutputToContain('Источник данных iiko не настроен')
            ->assertExitCode(1);
    }

    public function test_it_syncs_nomenclature_stock_and_consumption_from_configured_source(): void
    {
        $fake = new FakeIikoDataSource;
        $fake->withNomenclature(
            new NomenclatureItemDto(iikoId: 'uuid-1', name: 'Мука пшеничная', article: 'SKU-1', unit: 'кг'),
        );
        $fake->withStockBalances(
            new StockBalanceDto(productIikoId: 'uuid-1', snapshotDate: now(), stockCurrent: 380, stockInTransit: 20),
        );
        $fake->withConsumptionPeriods(
            new ConsumptionPeriodDto(
                productIikoId: 'uuid-1',
                periodType: ConsumptionPeriodType::Current,
                periodStart: now()->startOfMonth(),
                periodEnd: now(),
                avgDailyQty: 5,
            ),
        );

        $this->app->bind(IikoDataSourceInterface::class, fn () => $fake);

        $this->artisan('iiko:sync')->assertExitCode(0);

        $product = DimProduct::where('iiko_id', 'uuid-1')->firstOrFail();
        $this->assertSame('Мука пшеничная', $product->name);

        $this->assertDatabaseHas('fact_stock_balances', [
            'product_id' => $product->id,
            'stock_current' => 380,
            'stock_in_transit' => 20,
        ]);

        $this->assertDatabaseHas('fact_consumption_periods', [
            'product_id' => $product->id,
            'period_type' => 'current',
            'avg_daily_qty' => 5,
        ]);
    }

    public function test_it_skips_stock_and_consumption_for_unknown_products(): void
    {
        $fake = new FakeIikoDataSource;
        $fake->withStockBalances(
            new StockBalanceDto(productIikoId: 'unknown-uuid', snapshotDate: now(), stockCurrent: 100),
        );

        $this->app->bind(IikoDataSourceInterface::class, fn () => $fake);

        $this->artisan('iiko:sync')->assertExitCode(0);

        $this->assertDatabaseCount('fact_stock_balances', 0);
    }

    public function test_rerunning_sync_updates_existing_records_instead_of_duplicating(): void
    {
        $fake = new FakeIikoDataSource;
        $fake->withNomenclature(new NomenclatureItemDto(iikoId: 'uuid-1', name: 'Соль'));
        $fake->withStockBalances(new StockBalanceDto(productIikoId: 'uuid-1', snapshotDate: now(), stockCurrent: 100));

        $this->app->bind(IikoDataSourceInterface::class, fn () => $fake);

        $this->artisan('iiko:sync')->assertExitCode(0);
        $this->artisan('iiko:sync')->assertExitCode(0);

        $this->assertDatabaseCount('dim_products', 1);
        $this->assertDatabaseCount('fact_stock_balances', 1);
    }
}
