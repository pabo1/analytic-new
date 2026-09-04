<?php

namespace App\Services\AiAnalytics\Data;

/**
 * Ответ n8n-агента (см. ai-analytics-platform/n8n/workflows/ai-analytics-agent.json,
 * узел "Build Response") - строго та же структура, что и в п.3.2 ТЗ AI-Аналитики.
 */
final readonly class AgentResponse
{
    /**
     * @param  array<string, mixed>  $cubeQuery
     * @param  list<array<string, mixed>>  $data
     */
    public function __construct(
        public string $comment,
        public string $visualization,
        public array $cubeQuery,
        public array $data,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            comment: (string) ($payload['comment'] ?? ''),
            visualization: (string) ($payload['visualization'] ?? 'table'),
            cubeQuery: (array) ($payload['cube_query'] ?? []),
            data: array_values((array) ($payload['data'] ?? [])),
        );
    }
}
