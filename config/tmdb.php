<?php

return [
    // Existing TMDB_API_KEY contains the bearer read-access token, not a v3 query key.
    'access_token' => env('TMDB_API_KEY', ''),
    'base_url' => env('TMDB_BASE_URL', 'https://api.themoviedb.org/3'),
    'language' => env('TMDB_LANGUAGE', 'en-US'),
    'region' => env('TMDB_REGION', ''), // Empty means no regional restriction.

    // Seconds per request; concurrency is the maximum active request count.
    'connect_timeout' => (int) env('TMDB_CONNECT_TIMEOUT', 3),
    'timeout' => (int) env('TMDB_TIMEOUT', 10),
    'concurrency' => (int) env('TMDB_CONCURRENCY', 4),

    // These policies are consumed by the later repository/cache implementation.
    'cache' => [
        'store' => env('TMDB_CACHE_STORE', env('CACHE_STORE', 'file')),
        'prefix' => 'tmdb:v1',
        // All durations are seconds from fetch time. stale_ttl includes fresh_ttl.
        'policies' => [
            'catalog' => [
                'fresh_ttl' => (int) env('TMDB_CACHE_CATALOG_FRESH_TTL', 300),
                'stale_ttl' => (int) env('TMDB_CACHE_CATALOG_STALE_TTL', 3600),
            ],
            'detail' => [
                'fresh_ttl' => (int) env('TMDB_CACHE_DETAIL_FRESH_TTL', 3600),
                'stale_ttl' => (int) env('TMDB_CACHE_DETAIL_STALE_TTL', 86400),
            ],
            'reference' => [
                'fresh_ttl' => (int) env('TMDB_CACHE_REFERENCE_FRESH_TTL', 86400),
                'stale_ttl' => (int) env('TMDB_CACHE_REFERENCE_STALE_TTL', 604800),
            ],
            'search' => [
                'fresh_ttl' => (int) env('TMDB_CACHE_SEARCH_FRESH_TTL', 60),
                'stale_ttl' => (int) env('TMDB_CACHE_SEARCH_STALE_TTL', 300),
            ],
        ],
        // Only confirmed missing content may use this TTL, never upstream failures.
        'negative_ttl' => (int) env('TMDB_CACHE_NEGATIVE_TTL', 60),
    ],
];
