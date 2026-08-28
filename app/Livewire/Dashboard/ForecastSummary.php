<?php

namespace App\Livewire\Dashboard;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use App\Models\FactForecastResult;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Дашборд сводки — Автозаказ iiko'])]
class ForecastSummary extends Component
{
    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function resetFilters(): void
    {
        $this->status = '';
        $this->search = '';
    }

    public function render(): View
    {
        $latestDate = FactForecastResult::query()->max('calculated_at');

        $results = collect();
        $statusCounts = collect();
        $logisticianCounts = collect();

        if ($latestDate) {
            $query = FactForecastResult::query()
                ->with('product')
                ->where('calculated_at', $latestDate);

            if ($this->status !== '') {
                $query->where('status', $this->status);
            }

            if ($this->search !== '') {
                $query->whereHas('product', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'));
            }

            $results = $query->get()->sortBy(fn (FactForecastResult $result) => $result->product->name);

            $statusCounts = FactForecastResult::query()
                ->where('calculated_at', $latestDate)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $logisticianCounts = FactForecastResult::query()
                ->where('calculated_at', $latestDate)
                ->whereNotNull('logistician')
                ->selectRaw('logistician, count(*) as total')
                ->groupBy('logistician')
                ->pluck('total', 'logistician');
        }

        return view('livewire.dashboard.forecast-summary', [
            'results' => $results,
            'latestDate' => $latestDate,
            'statusCounts' => $statusCounts,
            'logisticianCounts' => $logisticianCounts,
            'statuses' => StockStatus::cases(),
            'logisticians' => Logistician::cases(),
        ]);
    }
}
