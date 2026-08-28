<?php

namespace Tests\Feature;

use App\Enums\StockStatus;
use App\Livewire\Nlq\Ask;
use App\Models\DimProduct;
use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\Data\NlqQueryPlan;
use App\Services\Nlq\NullNlqProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeNlqProvider;
use Tests\TestCase;

class AskComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_requires_a_non_empty_question(): void
    {
        Livewire::test(Ask::class)
            ->set('question', '   ')
            ->call('ask')
            ->assertSet('error', 'Введите вопрос.')
            ->assertSet('result', null);
    }

    public function test_it_shows_translation_errors_from_the_provider(): void
    {
        // Явный биндинг, чтобы тест не зависел от значения NLQ_DRIVER в окружении.
        $this->app->bind(NlqProviderInterface::class, fn () => new NullNlqProvider);

        Livewire::test(Ask::class)
            ->set('question', 'сколько позиций в статусе СРОЧНО?')
            ->call('ask')
            ->assertSet('result', null)
            ->assertSee('не настроен');
    }

    public function test_it_renders_results_from_a_configured_provider(): void
    {
        $product = DimProduct::factory()->groupA()->create(['name' => 'Rattan pepper']);
        $product->forecastResults()->create(['calculated_at' => now(), 'status' => StockStatus::Urgent]);

        $this->app->bind(
            NlqProviderInterface::class,
            fn () => new FakeNlqProvider(new NlqQueryPlan(status: StockStatus::Urgent->value, summary: 'Позиции СРОЧНО'))
        );

        Livewire::test(Ask::class)
            ->set('question', 'сколько позиций в статусе СРОЧНО?')
            ->call('ask')
            ->assertSet('error', null)
            ->assertSee('Rattan pepper')
            ->assertSee('Позиции СРОЧНО');
    }

    public function test_examples_are_rendered_as_suggestion_buttons(): void
    {
        // Клик обрабатывается на клиенте (Alpine: $wire.question = ...; $wire.ask()),
        // чтобы текст сразу появился в поле, а не только после ответа сервера —
        // Livewire::test() не выполняет JS, поэтому здесь проверяем только разметку.
        Livewire::test(Ask::class)
            ->assertSee('Покажи распределение по логистам')
            ->assertSeeHtml('$wire.question');
    }
}
