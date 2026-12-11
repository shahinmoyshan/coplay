<?php

return [
    'default' => env('SESSION_DRIVER', 'file'),
    // Session lifetime is in minutes; cache durations are in seconds.
    'lifetime' => (int) env('SESSION_LIFETIME', 120),
    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    'connections' => [
        'file' => [
            'driver' => 'file',
            'path' => dirname(__DIR__) . '/storage/framework/sessions',
        ],
        'redis' => [
            'driver' => 'redis',
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int) env('REDIS_PORT', 6379),
            'username' => env('REDIS_USERNAME', null),
            'password' => env('REDIS_PASSWORD', null),
            'database' => (int) env('REDIS_DATABASE', 0),
            'prefix' => env('REDIS_PREFIX', 'coplay') . ':v4:session',
            'timeout' => (float) env('REDIS_TIMEOUT', 2.5),
            'read_timeout' => (float) env('REDIS_READ_TIMEOUT', 2.5),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],
    ],

    // Retain PHP's conventional cookie name unless explicitly overridden.
    'cookie_name' => env('SESSION_COOKIE', 'PHPSESSID'),
    'cookie_settings' => [
        'path' => env('SESSION_COOKIE_PATH', '/'),
        'domain' => env('SESSION_COOKIE_DOMAIN', ''),
        'secure' => env('SESSION_COOKIE_SECURE', null), // null = detect HTTPS
        'http_only' => env('SESSION_COOKIE_HTTP_ONLY', true),
        'same_site' => env('SESSION_COOKIE_SAME_SITE', 'Lax'),
    ],
    'gc_probability' => (int) env('SESSION_GC_PROBABILITY', 1),
    'gc_divisor' => (int) env('SESSION_GC_DIVISOR', 100),
];
