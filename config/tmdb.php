<?php

return [
    'api_key' => env('TMDB_API_KEY', ''),
    'base_url' => 'https://api.themoviedb.org/3',
    'image_base_url' => 'https://image.tmdb.org/t/p/',
    'language' => env('TMDB_LANGUAGE', 'en-US'),
    'timeout' => (int) env('TMDB_TIMEOUT', 10),
    'retry_times' => (int) env('TMDB_RETRY_TIMES', 1),

    'cache' => [
        'store' => env('TMDB_CACHE_STORE'),
        'namespace' => 'tmdb',
        'ttl' => [
            'genres' => '+7 days',
            'lists' => '+6 hours',
            'details' => '+2 hours',
            'episodes_active' => '+30 minutes',
            'episodes_ended' => '+12 hours',
            'person' => '+6 hours',
            'discover' => '+1 hour',
            'search' => '+5 minutes',
        ],
    ],
];
