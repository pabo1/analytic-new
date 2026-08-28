<?php

namespace App\Services\Nlq;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use App\Models\FactForecastResult;
use App\Services\Nlq\Data\NlqQueryPlan;
use App\Services\Nlq\Data\NlqQueryResult;
use Illuminate\Support\Collection;

/**
 * Выполняет NlqQueryPlan строго через Eloquent — LLM никогда не строит SQL сам,
 * он лишь выбирает значения перечисляемых полей плана (см. GrokNlqProvider).
 */
class NlqQueryExecutor
{
    public function execute(NlqQueryPlan $plan): NlqQueryResult
    {
        $latestDate = FactForecastResult::query()->max('calculated_at');

        $query = FactForecastResult::query()->with('product');

        if ($latestDate) {
            $query->where('calculated_at', $latestDate);
        }

        if ($plan->status !== null) {
            $query->where('status', $plan->status);
        }

        if ($plan->logistician !== null) {
            $query->where('logistician', $plan->logistician);
        }

        if ($plan->abcGroup !== null) {
            $query->whereHas('product', fn ($q) => $q->where('abc_group', $plan->abcGroup));
        }

        $rows = $query->get()->sortBy(fn (FactForecastResult $r) => $r->product->name)->values();

        [$chartLabels, $chartValues] = match ($plan->groupBy) {
            'status' => $this->groupByStatus($rows),
            'abc_group' => $this->groupByAbcGroup($rows),
            'logistician' => $this->groupByLogistician($rows),
            default => [[], []],
        };

        return new NlqQueryResult(
            rows: $rows,
            chartLabels: $chartLabels,
            chartValues: $chartValues,
            chartType: $plan->groupBy !== null ? $plan->chartType : 'table',
            summary: $plan->summary,
        );
    }

    /**
     * @param  Collection<int, FactForecastResult>  $rows
     * @return array{0: list<string>, 1: list<int>}
     */
    private function groupByStatus(Collection $rows): array
    {
        $counts = $rows->countBy(fn (FactForecastResult $r) => $r->status->value);

        $labels = [];
        $values = [];

        foreach (StockStatus::cases() as $status) {
            $count = $counts->get($status->value, 0);

            if ($count > 0) {
                $labels[] = $status->label();
                $values[] = $count;
            }
        }

        return [$labels, $values];
    }

    /**
     * @param  Collection<int, FactForecastResult>  $rows
     * @return array{0: list<string>, 1: list<int>}
     */
    private function groupByAbcGroup(Collection $rows): array
    {
        $counts = $rows->countBy(fn (FactForecastResult $r) => $r->product->abc_group ?? '—');

        $labels = [];
        $values = [];

        foreach (['A', 'B', 'C', '—'] as $group) {
            $count = $counts->get($group, 0);

            if ($count > 0) {
                $labels[] = $group;
                $values[] = $count;
            }
        }

        return [$labels, $values];
    }

    /**
     * @param  Collection<int, FactForecastResult>  $rows
     * @return array{0: list<string>, 1: list<int>}
     */
    private function groupByLogistician(Collection $rows): array
    {
        $noLogistician = 'none';
        $counts = $rows->countBy(fn (FactForecastResult $r) => $r->logistician?->value ?? $noLogistician);

        $keys = [...array_map(fn (Logistician $l) => $l->value, Logistician::cases()), $noLogistician];

        $labels = [];
        $values = [];

        foreach ($keys as $key) {
            $count = $counts->get($key, 0);

            if ($count > 0) {
                // Логист не назначен: статус не требует маршрутизации (п.4 ТЗ) — МОЖНО ПОДОЖДАТЬ,
                // РУЧНОЙ КОНТРОЛЬ или НЕ ЗАКУПАТЬ.
                $labels[] = $key === $noLogistician ? 'Не требует доставки' : Logistician::from($key)->label();
                $values[] = $count;
            }
        }

        return [$labels, $values];
    }
}
