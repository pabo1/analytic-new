<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Провайдер перевода вопрос -> запрос
    |--------------------------------------------------------------------------
    |
    | Временное решение — Grok (дёшево, большой контекст, быстро обновляется).
    | Планируется переезд на Claude или Gemini, когда на них выделят бюджет.
    | Смена провайдера — это новый класс implements NlqProviderInterface и
    | ветка в AppServiceProvider, остальной код (Livewire-страница, executor)
    | не меняется.
    |
    | Значения: null | grok | claude | gemini
    |
    */

    'driver' => env('NLQ_DRIVER', 'null'),

    'grok' => [
        'base_url' => env('XAI_BASE_URL', 'https://api.x.ai/v1'),
        'api_key' => env('XAI_API_KEY', ''),
        'model' => env('XAI_MODEL', 'grok-4.6'),
    ],

    'claude' => [
        'api_key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', ''),
    ],

];
