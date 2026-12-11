<?php

return [
    'default' => env('CACHE_STORE', 'file'),
    'connections' => [
        'file' => [
            'driver' => 'file',
            // Never reuse storage/cache: its legacy payloads are incompatible.
            'path' => dirname(__DIR__) . '/storage/framework/temp/cache',
            'lock_path' => dirname(__DIR__) . '/storage/framework/temp/locks',
            'file_mode' => 0664,
            'dir_mode' => 0775,
            'fsync' => false,
            'guard_timeout' => 5.0,
            'gc_interval' => 300,
        ],
        'redis' => [
            'driver' => 'redis',
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int) env('REDIS_PORT', 6379),
            'username' => env('REDIS_USERNAME', null),
            'password' => env('REDIS_PASSWORD', null),
            'database' => (int) env('REDIS_DATABASE', 0),
            'prefix' => env('REDIS_PREFIX', 'coplay') . ':v4:cache',
            'timeout' => (float) env('REDIS_TIMEOUT', 2.5),
            'read_timeout' => (float) env('REDIS_READ_TIMEOUT', 2.5),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],
    ],
];
