<?php

namespace App\Services\Nlq\Data;

use App\Models\FactForecastResult;
use Illuminate\Support\Collection;

/**
 * Результат выполнения NlqQueryPlan: строки для таблицы и, если задана
 * группировка, готовые метки/значения для графика.
 */
final readonly class NlqQueryResult
{
    /**
     * @param  Collection<int, FactForecastResult>  $rows
     * @param  array<int, string>  $chartLabels
     * @param  array<int, int>  $chartValues
     */
    public function __construct(
        public Collection $rows,
        public array $chartLabels,
        public array $chartValues,
        public string $chartType,
        public string $summary,
    ) {}
}
