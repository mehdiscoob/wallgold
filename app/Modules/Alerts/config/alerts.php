<?php

return [
    'index' => env('ALERTS_INDEX', 'database'),

    'claim_batch' => (int) env('ALERTS_CLAIM_BATCH', 500),

    'redis' => [
        'connection' => env('ALERTS_REDIS_CONNECTION', 'default'),
        'key' => env('ALERTS_REDIS_KEY', 'alerts'),
    ],
];
