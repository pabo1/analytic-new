<?php

namespace App\Services\Forecast;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use App\Models\DimProduct;
use App\Models\SysSetting;
use App\Services\Forecast\Data\ForecastResult;

/**
 * Маршрутизатор распределения по логистам (п.4 ТЗ).
 */
class LogisticsRouterService
{
    public function assign(DimProduct $product, ForecastResult $result): ?Logistician
    {
        if (! $result->status->requiresLogisticsRouting()) {
            return null;
        }

        // Группа A (Критические) или статус СРОЧНО — минимальный срок доставки.
        if ($product->abc_group === 'A' || $result->status === StockStatus::Urgent) {
            return Logistician::Olya;
        }

        $slowDeliveryDays = SysSetting::get('logistician_2_delivery_days', 90);

        // Запас позволяет отложить поставку без падения остатка ниже нуля — более медленный канал.
        if ($result->daysOfSupply !== null && $result->daysOfSupply >= $slowDeliveryDays) {
            return Logistician::Valeriy;
        }

        return Logistician::Olya;
    }
}
