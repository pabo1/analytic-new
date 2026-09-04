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
 * Требует авторизованного пользователя (маршрут под auth+two-factor-enabled,
 * см. routes/api.php) - история привязана к user_id, не к анонимной сессии.
 */
class AiAgentController extends Controller
{
    public function __construct(private readonly N8nAgentClient $agent) {}

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:2000'],
        ]);

        $userId = $request->user()->id;

        AiChatMessage::create([
            'user_id' => $userId,
            'role' => 'user',
            'text' => $validated['question'],
        ]);

        try {
            $answer = $this->agent->ask($validated['question']);
        } catch (AiAgentException $e) {
            $message = AiChatMessage::create([
                'user_id' => $userId,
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
            'user_id' => $userId,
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
        $messages = AiChatMessage::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at')
            ->get([
                'role', 'text', 'visualization', 'cube_query', 'data', 'error', 'created_at',
            ]);

        return response()->json(['messages' => $messages]);
    }
}
