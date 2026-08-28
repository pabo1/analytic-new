<?php

namespace App\Services\Nlq;

use App\Enums\Logistician;
use App\Enums\StockStatus;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Переводит вопрос сотрудника в NlqQueryPlan через Google Gemini —
 * классический generateContent (https://ai.google.dev/api/generate-content),
 * стабильный не-бета эндпоинт. Бесплатный провайдер через Google AI Studio,
 * без карты. Модель по умолчанию — gemini-3.6-flash: самая свежая на момент
 * написания (gemini-3.7-flash) была временно перегружена (503) на бесплатном
 * тире — при желании можно сменить через GEMINI_MODEL в .env. См. заметку в
 * config/nlq.php про смену провайдера в будущем.
 *
 * Примечание: пробовали новый бета-эндпоинт /v1beta/interactions — тот
 * зависал без ответа при живом тесте (соединение устанавливалось, но сервер
 * не отвечал 45+ секунд), поэтому используем проверенный годами generateContent.
 *
 * Схема инструмента здесь СВОЯ (не через AbstractToolCallingNlqProvider::toolSchema()),
 * потому что Gemini использует урезанное подмножество OpenAPI-схемы: без обёртки
 * "type": "function", с "nullable": true вместо union-типа ["string","null"],
 * и с типами в верхнем регистре (OBJECT/STRING).
 *
 * Безопасность (whitelist-валидация ответа) — общая, см. AbstractToolCallingNlqProvider.
 */
class GeminiNlqProvider extends AbstractToolCallingNlqProvider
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
        $url = rtrim($this->baseUrl, '/')."/models/{$this->model}:generateContent?key=".urlencode($this->apiKey);

        return Http::timeout(30)->post($url, [
            'systemInstruction' => [
                'parts' => [['text' => $this->systemPrompt()]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $question]]],
            ],
            'tools' => [
                ['functionDeclarations' => [$this->geminiToolSchema()]],
            ],
            'toolConfig' => [
                'functionCallingConfig' => [
                    'mode' => 'ANY',
                    'allowedFunctionNames' => [static::TOOL_NAME],
                ],
            ],
        ]);
    }

    protected function extractToolArguments(?array $body): array
    {
        $parts = $body['candidates'][0]['content']['parts'] ?? [];

        foreach ($parts as $part) {
            if (($part['functionCall']['name'] ?? null) === static::TOOL_NAME) {
                return $this->decodeArguments($part['functionCall']['args'] ?? []);
            }
        }

        throw NlqTranslationException::noToolCall();
    }

    /**
     * @return array<string, mixed>
     */
    private function geminiToolSchema(): array
    {
        $statuses = array_map(fn (StockStatus $s) => $s->value, StockStatus::cases());
        $logisticians = array_map(fn (Logistician $l) => $l->value, Logistician::cases());

        return [
            'name' => static::TOOL_NAME,
            'description' => 'Безопасный план запроса к витрине прогноза автозаказа (только чтение, без SQL).',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'status' => [
                        'type' => 'STRING',
                        'enum' => $statuses,
                        'nullable' => true,
                        'description' => 'Фильтр по статусу позиции. Не указывать, если фильтр не нужен.',
                    ],
                    'abc_group' => [
                        'type' => 'STRING',
                        'enum' => ['A', 'B', 'C'],
                        'nullable' => true,
                        'description' => 'Фильтр по ABC-группе номенклатуры. Не указывать, если фильтр не нужен.',
                    ],
                    'logistician' => [
                        'type' => 'STRING',
                        'enum' => $logisticians,
                        'nullable' => true,
                        'description' => 'Фильтр по назначенному логисту. Не указывать, если фильтр не нужен.',
                    ],
                    'group_by' => [
                        'type' => 'STRING',
                        'enum' => ['status', 'abc_group', 'logistician'],
                        'nullable' => true,
                        'description' => 'Поле группировки для графика. Не указывать для списка без группировки.',
                    ],
                    'chart_type' => [
                        'type' => 'STRING',
                        'enum' => ['bar', 'pie', 'table'],
                        'description' => 'Как показать результат. table — без group_by.',
                    ],
                    'summary' => [
                        'type' => 'STRING',
                        'description' => 'Короткий пересказ вопроса на русском — что именно понято и будет показано.',
                    ],
                ],
                'required' => ['chart_type', 'summary'],
            ],
        ];
    }
}
