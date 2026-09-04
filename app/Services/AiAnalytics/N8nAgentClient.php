<?php

namespace App\Services\AiAnalytics;

use App\Services\AiAnalytics\Data\AgentResponse;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Тонкий клиент до n8n-агента (ai-analytics-platform) - сам вопрос переводит
 * в Cube-запрос и валидирует JSON n8n, Core API этого не дублирует, только
 * маршрутизирует (п.2 ТЗ: "маршрутизация запросов к n8n").
 */
class N8nAgentClient
{
    public function ask(string $question): AgentResponse
    {
        try {
            $response = Http::timeout((int) config('ai_analytics.timeout'))
                ->post(config('ai_analytics.n8n_webhook_url'), ['question' => $question]);
        } catch (Throwable $e) {
            throw AiAgentException::unreachable($e->getMessage());
        }

        if ($response->failed()) {
            throw AiAgentException::unreachable("HTTP {$response->status()}: ".$response->body());
        }

        $payload = $response->json();

        if (! is_array($payload) || ! isset($payload['comment'], $payload['visualization'])) {
            throw AiAgentException::malformedResponse();
        }

        return AgentResponse::fromArray($payload);
    }
}
