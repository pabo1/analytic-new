<?php

namespace App\Services\Forecast\Data;

use App\Enums\ScenarioType;
use App\Enums\StockStatus;

/**
 * Результат расчёта прогноза по одной товарной позиции (п.3.1, 3.2 ТЗ).
 */
final readonly class ForecastResult
{
    public function __construct(
        public StockStatus $status,
        public ?ScenarioType $scenario = null,
        public ?float $dFinal = null,
        public ?float $daysOfSupply = null,
        public ?int $targetStockDays = null,
    ) {}
}
