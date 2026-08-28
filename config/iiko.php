<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Источник данных iiko
    |--------------------------------------------------------------------------
    |
    | На момент написания не определено, какой именно API даст доступ к
    | номенклатуре/остаткам/расходу: публичный iikoCloud (api-ru.iiko.services)
    | покрывает только доставку/заказы и не содержит складских остатков и
    | отчётов по расходу — см. App\Services\Iiko\Contracts\IikoDataSourceInterface.
    | Скорее всего понадобится iikoServer RMS API (OLAP-отчёты) или iikoBiz.
    |
    | Значения: null | cloud | rms | biz
    |
    */

    'driver' => env('IIKO_DRIVER', 'null'),

    'cloud' => [
        'base_url' => env('IIKO_CLOUD_BASE_URL', 'https://api-ru.iiko.services'),
        'api_login' => env('IIKO_CLOUD_API_LOGIN'),
        'organization_id' => env('IIKO_CLOUD_ORGANIZATION_ID'),
    ],

    'rms' => [
        'base_url' => env('IIKO_RMS_BASE_URL'),
        'username' => env('IIKO_RMS_USERNAME'),
        'password' => env('IIKO_RMS_PASSWORD'),
    ],

    'biz' => [
        'base_url' => env('IIKO_BIZ_BASE_URL'),
        'api_key' => env('IIKO_BIZ_API_KEY'),
    ],

];
