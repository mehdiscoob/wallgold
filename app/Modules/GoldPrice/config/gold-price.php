<?php

return [
    'provider' => env('GOLD_PRICE_PROVIDER', 'mock'),

    'mock' => [
        'base_price' => env('GOLD_PRICE_MOCK_BASE', '2650.75'),
        'step' => env('GOLD_PRICE_MOCK_STEP', '1.50'),
    ],

    'api' => [
        'url' => env('GOLD_PRICE_API_URL'),
        'key' => env('GOLD_PRICE_API_KEY'),
        'timeout' => (int) env('GOLD_PRICE_API_TIMEOUT', 5),
        'retries' => (int) env('GOLD_PRICE_API_RETRIES', 3),
        'retry_sleep_ms' => (int) env('GOLD_PRICE_API_RETRY_SLEEP', 200),
    ],
];
