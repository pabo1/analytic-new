<?php

namespace App\Services\Forecast;

use App\Enums\ConsumptionPeriodType;
use App\Enums\Logistician;
use App\Enums\ScenarioType;
use App\Enums\StockStatus;
use App\Models\DimProduct;
use App\Models\SysSetting;
use App\Services\Forecast\Data\ForecastResult;

/**
 * Расчёт D_final, Days_of_Supply и итогового статуса позиции (п.2.3, 3.1, 3.2 ТЗ).
 */
class ForecastCalculationService
{
    public function calculate(DimProduct $product): ForecastResult
    {
        if ($product->is_manual_only) {
            return new ForecastResult(status: StockStatus::ManualOnly);
        }

        $stock = $product->stockBalances()->latest('snapshot_date')->first();
        $current = $product->consumptionPeriods()
            ->where('period_type', ConsumptionPeriodType::Current)
            ->latest('period_end')
            ->first();
        $lastMonth = $product->consumptionPeriods()
            ->where('period_type', ConsumptionPeriodType::LastMonth)
            ->latest('period_end')
            ->first();

        if (! $stock || ! $current || ! $lastMonth) {
            return new ForecastResult(status: StockStatus::ManualReview);
        }

        $targetStockDays = $product->targetStockDays();
        $scenario = ScenarioType::from(SysSetting::get('active_scenario', ScenarioType::Safe->value));
        $dFinal = $this->calculateDFinal($scenario, (float) $current->avg_daily_qty, (float) $lastMonth->avg_daily_qty);

        if ($dFinal <= 0.0) {
            return new ForecastResult(
                status: StockStatus::ManualReview,
                scenario: $scenario,
                dFinal: $dFinal,
                targetStockDays: $targetStockDays,
            );
        }

        $daysOfSupply = ((float) $stock->stock_current + (float) $stock->stock_in_transit) / $dFinal;
        $status = $this->resolveStatus($daysOfSupply, $targetStockDays, $scenario);

        return new ForecastResult(
            status: $status,
            scenario: $scenario,
            dFinal: $dFinal,
            daysOfSupply: $daysOfSupply,
            targetStockDays: $targetStockDays,
        );
    }

    /**
     * D_final = (Выбранный сценарий) × Коэффициент пикового периода × Сезонный коэффициент.
     */
    private function calculateDFinal(ScenarioType $scenario, float $dCurrent, float $dLastMonth): float
    {
        $weightCurrent = SysSetting::get('weight_current_period', 0.5);
        $weightLastMonth = SysSetting::get('weight_last_full_month', 0.5);

        $dBaseAvg = $dCurrent * $weightCurrent + $dLastMonth * $weightLastMonth;
        $dBaseMax = max($dCurrent, $dLastMonth);

        $dBase = match ($scenario) {
            ScenarioType::Minimal => $dBaseAvg * SysSetting::get('scenario_minimal_factor', 0.90),
            ScenarioType::Base => $dBaseAvg,
            ScenarioType::Safe => $dBaseMax,
            ScenarioType::Stress => $dBaseMax * SysSetting::get('scenario_stress_factor', 1.15),
        };

        $peakFactor = SysSetting::get('peak_period_factor', 1.0);
        $seasonalFactor = SysSetting::get('seasonal_factor', 1.0);

        return $dBase * $peakFactor * $seasonalFactor;
    }

    /**
     * Матрица статусов (п.3.2 ТЗ). МОЖНО ПОДОЖДАТЬ определяется буквально по ТЗ —
     * Days_of_Supply на уровне или выше Target_Stock_Days своей ABC-группы.
     * Остальные статусы — по срокам логистов (п.2.2, 4 ТЗ), с поправкой на
     * задержку для стресс-проверки при активном сценарии «Стресс».
     *
     * Побочный эффект принятых в ТЗ чисел: у групп A/B/C target (90/75/60) не
     * превышает срок Валерия (90), поэтому статус ПОДГОТОВИТЬ почти не
     * встречается — это свойство самих констант, а не ошибка данного условия.
     */
    private function resolveStatus(float $daysOfSupply, ?int $targetStockDays, ScenarioType $scenario): StockStatus
    {
        if ($targetStockDays !== null && $daysOfSupply >= $targetStockDays) {
            return StockStatus::CanWait;
        }

        $fastDeliveryDays = Logistician::Olya->deliveryDays($scenario);
        $slowDeliveryDays = Logistician::Valeriy->deliveryDays($scenario);
        $prepareHorizonDays = SysSetting::get('horizon_prepare_order_days', 14);

        return match (true) {
            $daysOfSupply <= $fastDeliveryDays => StockStatus::Urgent,
            $daysOfSupply <= $slowDeliveryDays => StockStatus::OrderNow,
            $daysOfSupply <= $slowDeliveryDays + $prepareHorizonDays => StockStatus::Prepare,
            default => StockStatus::CanWait,
        };
    }
}
