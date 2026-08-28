<?php

namespace App\Console\Commands;

use App\Models\DimProduct;
use App\Models\FactConsumptionPeriod;
use App\Models\FactStockBalance;
use App\Services\Iiko\Contracts\IikoDataSourceInterface;
use App\Services\Iiko\Data\ConsumptionPeriodDto;
use App\Services\Iiko\Data\NomenclatureItemDto;
use App\Services\Iiko\Data\StockBalanceDto;
use App\Services\Iiko\IikoNotConfiguredException;
use Illuminate\Console\Command;

class SyncIikoDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'iiko:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ежедневная синхронизация номенклатуры, остатков и расхода из iiko (п.5.2 ТЗ). Строго Read-Only.';

    public function handle(IikoDataSourceInterface $source): int
    {
        try {
            $this->syncNomenclature($source);
            $this->syncStockBalances($source);
            $this->syncConsumptionPeriods($source);
        } catch (IikoNotConfiguredException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Синхронизация iiko завершена.');

        return self::SUCCESS;
    }

    private function syncNomenclature(IikoDataSourceInterface $source): void
    {
        $count = 0;

        foreach ($source->fetchNomenclature() as $item) {
            /** @var NomenclatureItemDto $item */
            DimProduct::updateOrCreate(
                ['iiko_id' => $item->iikoId],
                [
                    'name' => $item->name,
                    'article' => $item->article,
                    'unit' => $item->unit,
                ]
            );
            $count++;
        }

        $this->line("Номенклатура: {$count}");
    }

    private function syncStockBalances(IikoDataSourceInterface $source): void
    {
        $count = 0;

        foreach ($source->fetchStockBalances() as $balance) {
            /** @var StockBalanceDto $balance */
            $product = DimProduct::query()->where('iiko_id', $balance->productIikoId)->first();

            if (! $product) {
                continue;
            }

            FactStockBalance::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'snapshot_date' => $balance->snapshotDate->format('Y-m-d'),
                ],
                [
                    'stock_current' => $balance->stockCurrent,
                    'stock_in_transit' => $balance->stockInTransit,
                ]
            );
            $count++;
        }

        $this->line("Остатки: {$count}");
    }

    private function syncConsumptionPeriods(IikoDataSourceInterface $source): void
    {
        $count = 0;

        foreach ($source->fetchConsumptionPeriods() as $period) {
            /** @var ConsumptionPeriodDto $period */
            $product = DimProduct::query()->where('iiko_id', $period->productIikoId)->first();

            if (! $product) {
                continue;
            }

            FactConsumptionPeriod::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'period_type' => $period->periodType->value,
                    'period_end' => $period->periodEnd->format('Y-m-d'),
                ],
                [
                    'period_start' => $period->periodStart->format('Y-m-d'),
                    'avg_daily_qty' => $period->avgDailyQty,
                ]
            );
            $count++;
        }

        $this->line("Периоды расхода: {$count}");
    }
}
