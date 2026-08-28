<?php

namespace App\Livewire\Nlq;

use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\Data\NlqQueryResult;
use App\Services\Nlq\NlqQueryExecutor;
use App\Services\Nlq\NlqTranslationException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Спросить — Автозаказ iiko'])]
class Ask extends Component
{
    public string $question = '';

    public ?NlqQueryResult $result = null;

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
        $this->result = null;

        $question = trim($this->question);

        if ($question === '') {
            $this->error = 'Введите вопрос.';

            return;
        }

        try {
            $plan = $provider->translate($question);
            $this->result = $executor->execute($plan);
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
