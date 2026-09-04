<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CORS - фронт AI-Аналитики (Nuxt, ai-analytics-platform/frontend) на
    | отдельном порту (3000), ходит сюда напрямую из браузера с cookie-сессией
    | (Sanctum SPA, см. bootstrap/app.php statefulApi() + config/sanctum.php),
    | не через свой серверный роут - поэтому credentials обязательны, а
    | allowed_origins не может быть "*" (браузер credentialed-запросы с
    | wildcard-origin не пропускает).
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'login', 'logout', 'two-factor-challenge', 'user/two-factor-authentication'],

    'allowed_methods' => ['*'],

    'allowed_origins' => explode(',', env('AI_ANALYTICS_CORS_ORIGINS', 'http://localhost:3000')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
