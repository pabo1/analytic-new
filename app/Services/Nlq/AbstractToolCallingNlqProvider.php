<?php

namespace App\Services\Nlq;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\Data\NlqQueryPlan;
use Illuminate\Http\Client\Response;
use Throwable;

/**
 * Общая часть провайдеров NLQ, построенных вокруг tool/function-calling
 * (Grok, Gemini — API-шейпы почти идентичны: response-style JSON с массивом
 * шагов/output и вызовом единственного инструмента report_query_plan).
 *
 * Наследник отвечает только за HTTP-специфику конкретного API: адрес,
 * авторизацию, точное место tool_choice в теле запроса и путь до
 * function-call в ответе. Схема инструмента, whitelist-валидация и сборка
 * NlqQueryPlan — общие, чтобы третий провайдер (Claude/Gemini, когда
 * определится бюджет) добавлялся минимальным диффом.
 */
abstract class AbstractToolCallingNlqProvider implements NlqProviderInterface
{
    protected const string TOOL_NAME = 'report_query_plan';

    public function translate(string $question): NlqQueryPlan
    {
        $this->guardConfigured();

        try {
            $response = $this->sendRequest($question);
        } catch (Throwable $e) {
            throw NlqTranslationException::providerError($e->getMessage());
        }

        if ($response->failed()) {
            throw NlqTranslationException::providerError(
                "HTTP {$response->status()}: ".$response->body()
            );
        }

        $arguments = $this->extractToolArguments($response->json());

        return $this->toPlan($arguments);
    }

    /**
     * Бросить NlqTranslationException::notConfigured(), если не хватает кредов.
     */
    abstract protected function guardConfigured(): void;

    /**
     * Выполнить запрос к API провайдера с системным промптом, вопросом и
     * схемой инструмента (self::toolSchema()), принудительно требуя его вызов.
     */
    abstract protected function sendRequest(string $question): Response;

    /**
     * Найти вызов report_query_plan в теле ответа и вернуть его аргументы
     * (декодированные through static::decodeArguments()).
     *
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    abstract protected function extractToolArguments(?array $body): array;

    protected function systemPrompt(): string
    {
        return 'Ты переводишь вопрос сотрудника ресторанного бэк-офиса на русском языке в план '.
            'безопасного read-only запроса к витрине прогноза автозаказа. Всегда отвечай ТОЛЬКО '.
            'вызовом инструмента '.static::TOOL_NAME.'. Никогда не пиши SQL и не отвечай текстом.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function toolSchema(): array
    {
        $statuses = array_map(fn (StockStatus $s) => $s->value, StockStatus::cases());
        $logisticians = array_map(fn (Logistician $l) => $l->value, Logistician::cases());

        return [
            'type' => 'function',
            'name' => static::TOOL_NAME,
            'description' => 'Безопасный план запроса к витрине прогноза автозаказа (только чтение, без SQL).',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'status' => [
                        'type' => ['string', 'null'],
                        'enum' => [...$statuses, null],
                        'description' => 'Фильтр по статусу позиции. null — все статусы.',
                    ],
                    'abc_group' => [
                        'type' => ['string', 'null'],
                        'enum' => ['A', 'B', 'C', null],
                        'description' => 'Фильтр по ABC-группе номенклатуры. null — все группы.',
                    ],
                    'logistician' => [
                        'type' => ['string', 'null'],
                        'enum' => [...$logisticians, null],
                        'description' => 'Фильтр по назначенному логисту. null — без фильтра.',
                    ],
                    'group_by' => [
                        'type' => ['string', 'null'],
                        'enum' => ['status', 'abc_group', 'logistician', null],
                        'description' => 'Поле группировки для графика. null — список позиций без группировки.',
                    ],
                    'chart_type' => [
                        'type' => 'string',
                        'enum' => ['bar', 'pie', 'table'],
                        'description' => 'Как показать результат. table — без group_by.',
                    ],
                    'summary' => [
                        'type' => 'string',
                        'description' => 'Короткий пересказ вопроса на русском — что именно понято и будет показано.',
                    ],
                ],
                'required' => ['chart_type', 'summary'],
                'additionalProperties' => false,
            ],
        ];
    }

    /**
     * Аргументы инструмента приходят то JSON-строкой (Grok), то уже готовым
     * объектом (Gemini) — приводим к массиву в обоих случаях.
     *
     * @return array<string, mixed>
     */
    protected function decodeArguments(mixed $raw): array
    {
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function toPlan(array $arguments): NlqQueryPlan
    {
        $statuses = array_map(fn (StockStatus $s) => $s->value, StockStatus::cases());
        $logisticians = array_map(fn (Logistician $l) => $l->value, Logistician::cases());

        return new NlqQueryPlan(
            status: $this->whitelisted($arguments['status'] ?? null, $statuses),
            abcGroup: $this->whitelisted($arguments['abc_group'] ?? null, ['A', 'B', 'C']),
            logistician: $this->whitelisted($arguments['logistician'] ?? null, $logisticians),
            groupBy: $this->whitelisted($arguments['group_by'] ?? null, ['status', 'abc_group', 'logistician']),
            chartType: $this->whitelisted($arguments['chart_type'] ?? null, ['bar', 'pie', 'table']) ?? 'table',
            summary: is_string($arguments['summary'] ?? null) ? $arguments['summary'] : '',
        );
    }

    /**
     * @param  list<string>  $allowed
     */
    protected function whitelisted(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }
}
