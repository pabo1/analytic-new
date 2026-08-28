<?php

namespace Tests\Feature;

use App\Services\Nlq\GrokNlqProvider;
use App\Services\Nlq\NlqTranslationException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GrokNlqProviderTest extends TestCase
{
    public function test_it_throws_when_api_key_is_missing(): void
    {
        $provider = new GrokNlqProvider(baseUrl: 'https://api.x.ai/v1', apiKey: '', model: 'grok-4.6');

        $this->expectException(NlqTranslationException::class);

        $provider->translate('сколько позиций в статусе СРОЧНО?');
    }

    public function test_it_sends_a_forced_tool_call_request_and_parses_the_plan(): void
    {
        Http::fake([
            'api.x.ai/v1/responses' => Http::response([
                'output' => [
                    [
                        'type' => 'function_call',
                        'name' => 'report_query_plan',
                        'arguments' => json_encode([
                            'status' => 'urgent',
                            'abc_group' => null,
                            'logistician' => null,
                            'group_by' => null,
                            'chart_type' => 'table',
                            'summary' => 'Позиции в статусе СРОЧНО.',
                        ]),
                    ],
                ],
            ], 200),
        ]);

        $provider = new GrokNlqProvider(baseUrl: 'https://api.x.ai/v1', apiKey: 'test-key', model: 'grok-4.6');

        $plan = $provider->translate('сколько позиций в статусе СРОЧНО?');

        $this->assertSame('urgent', $plan->status);
        $this->assertSame('Позиции в статусе СРОЧНО.', $plan->summary);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.x.ai/v1/responses'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $request['model'] === 'grok-4.6'
                && $request['tool_choice'] === 'required'
                && $request['tools'][0]['name'] === 'report_query_plan';
        });
    }

    public function test_it_throws_when_model_responds_with_text_instead_of_tool_call(): void
    {
        Http::fake([
            'api.x.ai/v1/responses' => Http::response([
                'output' => [
                    ['type' => 'message', 'content' => 'Не понял вопрос'],
                ],
            ], 200),
        ]);

        $provider = new GrokNlqProvider(baseUrl: 'https://api.x.ai/v1', apiKey: 'test-key', model: 'grok-4.6');

        $this->expectException(NlqTranslationException::class);

        $provider->translate('что-то невнятное');
    }

    public function test_it_throws_on_http_failure(): void
    {
        Http::fake([
            'api.x.ai/v1/responses' => Http::response(['error' => 'bad request'], 400),
        ]);

        $provider = new GrokNlqProvider(baseUrl: 'https://api.x.ai/v1', apiKey: 'test-key', model: 'grok-4.6');

        $this->expectException(NlqTranslationException::class);

        $provider->translate('вопрос');
    }

    public function test_it_discards_values_outside_the_enum_whitelist(): void
    {
        Http::fake([
            'api.x.ai/v1/responses' => Http::response([
                'output' => [
                    [
                        'type' => 'function_call',
                        'name' => 'report_query_plan',
                        'arguments' => json_encode([
                            'status' => 'not-a-real-status',
                            'abc_group' => 'Z',
                            'logistician' => 'someone-else',
                            'group_by' => 'garbage',
                            'chart_type' => 'unknown-chart',
                            'summary' => 'ок',
                        ]),
                    ],
                ],
            ], 200),
        ]);

        $provider = new GrokNlqProvider(baseUrl: 'https://api.x.ai/v1', apiKey: 'test-key', model: 'grok-4.6');

        $plan = $provider->translate('вопрос');

        $this->assertNull($plan->status);
        $this->assertNull($plan->abcGroup);
        $this->assertNull($plan->logistician);
        $this->assertNull($plan->groupBy);
        $this->assertSame('table', $plan->chartType);
    }
}
