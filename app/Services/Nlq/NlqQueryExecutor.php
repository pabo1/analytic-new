<?php

namespace App\Services\Nlq;

use App\Models\FactForecastResult;
use App\Services\Nlq\Data\NlqQueryPlan;
use App\Services\Nlq\Data\NlqQueryResult;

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

        $chartLabels = [];
        $chartValues = [];

        if ($plan->groupBy !== null) {
            $grouped = match ($plan->groupBy) {
                'status' => $rows->groupBy(fn (FactForecastResult $r) => $r->status->label()),
                'abc_group' => $rows->groupBy(fn (FactForecastResult $r) => $r->product->abc_group ?? '—'),
                'logistician' => $rows->groupBy(fn (FactForecastResult $r) => $r->logistician?->label() ?? '—'),
                default => collect(),
            };

            foreach ($grouped as $label => $items) {
                $chartLabels[] = (string) $label;
                $chartValues[] = $items->count();
            }
        }

        return new NlqQueryResult(
            rows: $rows,
            chartLabels: $chartLabels,
            chartValues: $chartValues,
            chartType: $plan->groupBy !== null ? $plan->chartType : 'table',
            summary: $plan->summary,
        );
    }
}
