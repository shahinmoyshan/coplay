<?php

return [
    'key' => env('APP_KEY'), // Application key for encryption

    'debug' => env('APP_DEBUG', false), // Enable or disable debug mode
    'env' => env('APP_ENV', 'production'),

    'name' => env('APP_NAME', 'CoPlay'), // Application name
    'timezone' => env('APP_TIMEZONE', 'UTC'), // Application timezone
    'locale' => env('APP_LOCALE', 'en'), // Default language
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'url' => env('APP_URL', 'http://localhost:8080'), // Application URL

    // Directory paths
    'storage_dir' => dirname(__DIR__) . '/storage', // Storage directory
    'temp_dir' => dirname(__DIR__) . '/storage/framework/temp', // Temporary files directory
    'upload_dir' => dirname(__DIR__) . '/storage/app/public', // Upload directory
    'views_dir' => dirname(__DIR__) . '/resources/views', // Template directory
    'locale_dir' => dirname(__DIR__) . '/resources/languages', // Language files directory

    // URL settings
    'media_url' => '/uploads/', // Media URL
    'asset_url' => '/assets/', // Asset URL

    // Comma-separated proxy IPs/CIDRs. Trust no proxies unless explicitly configured.
    'trusted_proxies' => array_values(array_unique(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', ''))
    )))),
    'trusted_proxy_header' => env('TRUSTED_PROXY_HEADER', 'x-forwarded-for'),
];
