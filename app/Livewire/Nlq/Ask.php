<?php

namespace App\Livewire\Nlq;

use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\NlqQueryExecutor;
use App\Services\Nlq\NlqTranslationException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Спросить — Автозаказ iiko'])]
class Ask extends Component
{
    public string $question = '';

    public bool $hasResult = false;

    /**
     * @var list<array{name: string, abc_group: ?string, status_label: string, status_badge: string, days_of_supply: ?string, logistician_label: ?string}>
     */
    public array $rows = [];

    /**
     * @var list<string>
     */
    public array $chartLabels = [];

    /**
     * @var list<int>
     */
    public array $chartValues = [];

    public string $chartType = 'table';

    public string $summary = '';

    public ?string $error = null;

    public bool $loading = false;

    /**
     * @var list<string>
     */
    public array $examples = [
        'Сколько позиций сейчас в статусе СРОЧНО?',
        'Покажи распределение по логистам',
        'Какие товары группы A нужно заказать сейчас?',
        'Разбивка по статусам для группы C',
    ];

    public function ask(NlqProviderInterface $provider, NlqQueryExecutor $executor): void
    {
        $this->error = null;
        $this->hasResult = false;

        $question = trim($this->question);

        if ($question === '') {
            $this->error = 'Введите вопрос.';

            return;
        }

        try {
            $plan = $provider->translate($question);
            $result = $executor->execute($plan);

            $this->rows = $result->rows->map(fn ($r) => [
                'name' => $r->product->name,
                'abc_group' => $r->product->abc_group,
                'status_label' => $r->status->label(),
                'status_badge' => $r->status->badgeClasses(),
                'days_of_supply' => $r->days_of_supply,
                'logistician_label' => $r->logistician?->label(),
            ])->all();
            $this->chartLabels = $result->chartLabels;
            $this->chartValues = $result->chartValues;
            $this->chartType = $result->chartType;
            $this->summary = $result->summary;
            $this->hasResult = true;
        } catch (NlqTranslationException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function useExample(string $example): void
    {
        $this->question = $example;
        $this->ask(app(NlqProviderInterface::class), app(NlqQueryExecutor::class));
    }

    public function render(): View
    {
        return view('livewire.nlq.ask');
    }
}
