<?php

namespace App\Console\Commands;

use App\Models\DimProduct;
use App\Models\FactForecastResult;
use App\Services\Forecast\ForecastCalculationService;
use App\Services\Forecast\LogisticsRouterService;
use Illuminate\Console\Command;

class CalculateForecastCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'forecast:calculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Рассчитать D_final, Days_of_Supply, статусы и распределение по логистам для активной номенклатуры (п.3, 4 ТЗ)';

    public function handle(ForecastCalculationService $calculator, LogisticsRouterService $router): int
    {
        $calculatedAt = now()->toDateString();
        $count = 0;

        DimProduct::query()
            ->where('is_active', true)
            ->chunkById(200, function ($products) use ($calculator, $router, $calculatedAt, &$count) {
                foreach ($products as $product) {
                    $result = $calculator->calculate($product);
                    $logistician = $router->assign($product, $result);

                    FactForecastResult::updateOrCreate(
                        ['product_id' => $product->id, 'calculated_at' => $calculatedAt],
                        [
                            'scenario' => $result->scenario?->value,
                            'd_final' => $result->dFinal,
                            'days_of_supply' => $result->daysOfSupply,
                            'target_stock_days' => $result->targetStockDays,
                            'status' => $result->status->value,
                            'logistician' => $logistician?->value,
                        ]
                    );

                    $count++;
                }
            });

        $this->info("Рассчитано позиций: {$count}");

        return self::SUCCESS;
    }
}
