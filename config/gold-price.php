<?php

return [
    'provider' => env('GOLD_PRICE_PROVIDER', 'mock'),

    'api' => [
        'url' => env('GOLD_PRICE_API_URL'),
        'key' => env('GOLD_PRICE_API_KEY'),
        'timeout' => (int) env('GOLD_PRICE_API_TIMEOUT', 5),
    ],
];
