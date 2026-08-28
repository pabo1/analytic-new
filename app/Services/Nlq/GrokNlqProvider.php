<?php

namespace App\Services\Nlq;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use App\Services\Nlq\Contracts\NlqProviderInterface;
use App\Services\Nlq\Data\NlqQueryPlan;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Переводит вопрос сотрудника в NlqQueryPlan через xAI Grok (Responses API,
 * https://docs.x.ai/docs/guides/function-calling). Временное решение — см.
 * заметку в config/nlq.php: планируется переезд на Claude/Gemini.
 *
 * Безопасность: Grok никогда не видит схему БД и не пишет SQL. Он может
 * ответить только вызовом инструмента report_query_plan со строго
 * перечисляемыми полями (enum). Ответ дополнительно провалидирован здесь —
 * любое значение вне whitelist отбрасывается в null, а не передаётся дальше.
 */
class GrokNlqProvider implements NlqProviderInterface
{
    private const string TOOL_NAME = 'report_query_plan';

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    public function translate(string $question): NlqQueryPlan
    {
        if ($this->apiKey === '') {
            throw NlqTranslationException::notConfigured();
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->post(rtrim($this->baseUrl, '/').'/responses', [
                    'model' => $this->model,
                    'input' => [
                        ['role' => 'system', 'content' => $this->systemPrompt()],
                        ['role' => 'user', 'content' => $question],
                    ],
                    'tools' => [$this->toolSchema()],
                    'tool_choice' => 'required',
                ]);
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

    private function systemPrompt(): string
    {
        return 'Ты переводишь вопрос сотрудника ресторанного бэк-офиса на русском языке в план '.
            'безопасного read-only запроса к витрине прогноза автозаказа. Всегда отвечай ТОЛЬКО '.
            'вызовом инструмента '.self::TOOL_NAME.'. Никогда не пиши SQL и не отвечай текстом.';
    }

    /**
     * @return array<string, mixed>
     */
    private function toolSchema(): array
    {
        $statuses = array_map(fn (StockStatus $s) => $s->value, StockStatus::cases());
        $logisticians = array_map(fn (Logistician $l) => $l->value, Logistician::cases());

        return [
            'type' => 'function',
            'name' => self::TOOL_NAME,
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
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    private function extractToolArguments(?array $body): array
    {
        $output = $body['output'] ?? [];

        foreach ($output as $item) {
            $isToolCall = ($item['type'] ?? null) === 'function_call'
                && ($item['name'] ?? null) === self::TOOL_NAME;

            if (! $isToolCall) {
                continue;
            }

            $rawArguments = $item['arguments'] ?? '{}';
            $decoded = is_string($rawArguments) ? json_decode($rawArguments, true) : $rawArguments;

            return is_array($decoded) ? $decoded : [];
        }

        throw NlqTranslationException::noToolCall();
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function toPlan(array $arguments): NlqQueryPlan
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
    private function whitelisted(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }
}
