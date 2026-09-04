<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiChatMessage;
use App\Services\AiAnalytics\AiAgentException;
use App\Services\AiAnalytics\N8nAgentClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Core API AI-Аналитики (п.2, п.4 ТЗ): принимает вопрос от фронта, шлёт в
 * n8n, сохраняет обе стороны диалога в историю. Саму логику агента
 * (перевод в Cube-запрос, вызов LLM) не дублирует - см. N8nAgentClient.
 *
 * Сессия - анонимный UUID с фронта (localStorage), не пользователь: полноценной
 * авторизации в Core API пока нет (см. ai-analytics-platform/README.md).
 */
class AiAgentController extends Controller
{
    public function __construct(private readonly N8nAgentClient $agent) {}

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'uuid'],
            'question' => ['required', 'string', 'max:2000'],
        ]);

        AiChatMessage::create([
            'session_id' => $validated['session_id'],
            'role' => 'user',
            'text' => $validated['question'],
        ]);

        try {
            $answer = $this->agent->ask($validated['question']);
        } catch (AiAgentException $e) {
            $message = AiChatMessage::create([
                'session_id' => $validated['session_id'],
                'role' => 'assistant',
                'text' => $e->getMessage(),
                'error' => true,
            ]);

            return response()->json([
                'comment' => $message->text,
                'visualization' => 'table',
                'cube_query' => [],
                'data' => [],
                'error' => true,
            ], 502);
        }

        AiChatMessage::create([
            'session_id' => $validated['session_id'],
            'role' => 'assistant',
            'text' => $answer->comment,
            'visualization' => $answer->visualization,
            'cube_query' => $answer->cubeQuery,
            'data' => $answer->data,
        ]);

        return response()->json([
            'comment' => $answer->comment,
            'visualization' => $answer->visualization,
            'cube_query' => $answer->cubeQuery,
            'data' => $answer->data,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'uuid'],
        ]);

        $messages = AiChatMessage::query()
            ->where('session_id', $validated['session_id'])
            ->orderBy('created_at')
            ->get([
                'role', 'text', 'visualization', 'cube_query', 'data', 'error', 'created_at',
            ]);

        return response()->json(['messages' => $messages]);
    }
}
