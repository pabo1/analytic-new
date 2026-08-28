<?php

namespace Tests\Feature;

use App\Services\Nlq\GeminiNlqProvider;
use App\Services\Nlq\NlqTranslationException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiNlqProviderTest extends TestCase
{
    private const string BASE_URL = 'https://generativelanguage.googleapis.com/v1beta';

    public function test_it_throws_when_api_key_is_missing(): void
    {
        $provider = new GeminiNlqProvider(baseUrl: self::BASE_URL, apiKey: '', model: 'gemini-3.6-flash');

        $this->expectException(NlqTranslationException::class);

        $provider->translate('сколько позиций в статусе СРОЧНО?');
    }

    public function test_it_sends_a_forced_tool_call_request_and_parses_the_plan(): void
    {
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'functionCall' => [
                                        'name' => 'report_query_plan',
                                        'args' => [
                                            'status' => 'urgent',
                                            'chart_type' => 'table',
                                            'summary' => 'Позиции в статусе СРОЧНО.',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $provider = new GeminiNlqProvider(baseUrl: self::BASE_URL, apiKey: 'test-key', model: 'gemini-3.6-flash');

        $plan = $provider->translate('сколько позиций в статусе СРОЧНО?');

        $this->assertSame('urgent', $plan->status);
        $this->assertSame('Позиции в статусе СРОЧНО.', $plan->summary);

        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), self::BASE_URL.'/models/gemini-3.6-flash:generateContent')
                && str_contains($request->url(), 'key=test-key')
                && $request['toolConfig']['functionCallingConfig']['mode'] === 'ANY'
                && $request['toolConfig']['functionCallingConfig']['allowedFunctionNames'] === ['report_query_plan']
                && $request['tools'][0]['functionDeclarations'][0]['name'] === 'report_query_plan'
                && $request['contents'][0]['parts'][0]['text'] === 'сколько позиций в статусе СРОЧНО?';
        });
    }

    public function test_it_throws_when_model_responds_without_a_tool_call(): void
    {
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Не понял вопрос']]]],
                ],
            ], 200),
        ]);

        $provider = new GeminiNlqProvider(baseUrl: self::BASE_URL, apiKey: 'test-key', model: 'gemini-3.6-flash');

        $this->expectException(NlqTranslationException::class);

        $provider->translate('что-то невнятное');
    }

    public function test_it_throws_on_http_failure(): void
    {
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response(['error' => ['message' => 'high demand']], 503),
        ]);

        $provider = new GeminiNlqProvider(baseUrl: self::BASE_URL, apiKey: 'test-key', model: 'gemini-3.6-flash');

        $this->expectException(NlqTranslationException::class);

        $provider->translate('вопрос');
    }

    public function test_it_discards_values_outside_the_enum_whitelist(): void
    {
        Http::fake([
            '*generativelanguage.googleapis.com*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'functionCall' => [
                                        'name' => 'report_query_plan',
                                        'args' => [
                                            'status' => 'not-a-real-status',
                                            'abc_group' => 'Z',
                                            'logistician' => 'someone-else',
                                            'group_by' => 'garbage',
                                            'chart_type' => 'unknown-chart',
                                            'summary' => 'ок',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $provider = new GeminiNlqProvider(baseUrl: self::BASE_URL, apiKey: 'test-key', model: 'gemini-3.6-flash');

        $plan = $provider->translate('вопрос');

        $this->assertNull($plan->status);
        $this->assertNull($plan->abcGroup);
        $this->assertNull($plan->logistician);
        $this->assertNull($plan->groupBy);
        $this->assertSame('table', $plan->chartType);
    }
}
