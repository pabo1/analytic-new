<?php

namespace App\Services\Nlq;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Переводит вопрос сотрудника в NlqQueryPlan через xAI Grok (Responses API,
 * https://docs.x.ai/docs/guides/function-calling). Временное решение — см.
 * заметку в config/nlq.php: планируется переезд на Claude/Gemini.
 *
 * Безопасность (общая для всех провайдеров) — см. AbstractToolCallingNlqProvider:
 * LLM никогда не видит схему БД и не пишет SQL, только вызывает инструмент
 * report_query_plan со строго перечисляемыми полями, провалидированными повторно.
 */
class GrokNlqProvider extends AbstractToolCallingNlqProvider
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    protected function guardConfigured(): void
    {
        if ($this->apiKey === '') {
            throw NlqTranslationException::notConfigured();
        }
    }

    protected function sendRequest(string $question): Response
    {
        return Http::withToken($this->apiKey)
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
    }

    protected function extractToolArguments(?array $body): array
    {
        $output = $body['output'] ?? [];

        foreach ($output as $item) {
            $isToolCall = ($item['type'] ?? null) === 'function_call'
                && ($item['name'] ?? null) === static::TOOL_NAME;

            if ($isToolCall) {
                return $this->decodeArguments($item['arguments'] ?? '{}');
            }
        }

        throw NlqTranslationException::noToolCall();
    }
}
