<?php

return [
    'index' => env('ALERTS_INDEX', 'database'),

    'claim_batch' => (int) env('ALERTS_CLAIM_BATCH', 500),

    'claim_workers' => (int) env('ALERTS_CLAIM_WORKERS', 4),

    'redis' => [
        'connection' => env('ALERTS_REDIS_CONNECTION', 'default'),
        'key' => env('ALERTS_REDIS_KEY', 'alerts'),
    ],

    'watch' => [
        'interval_ms' => (int) env('ALERTS_WATCH_INTERVAL_MS', 1000),
        'max_ticks' => (int) env('ALERTS_WATCH_MAX_TICKS', 3600),
        'memory_mb' => (int) env('ALERTS_WATCH_MEMORY_MB', 128),
    ],
];
