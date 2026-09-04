<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CORS - фронт AI-Аналитики (Nuxt, ai-analytics-platform/frontend) на
    | отдельном порту/хосте, ходит сюда через свой серверный роут /api/ai/*.
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => explode(',', env('AI_ANALYTICS_CORS_ORIGINS', 'http://localhost:3000')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
