<?php

return [
    'departure_delay_threshold_minutes' => (int) env(
        'CARGOTRACE_DEPARTURE_DELAY_THRESHOLD_MINUTES',
        60
    ),
    'weather_api_url' => env(
        'CARGOTRACE_WEATHER_API_URL',
        'https://api.open-meteo.com/v1/forecast'
    ),
    'marine_weather_api_url' => env(
        'CARGOTRACE_MARINE_WEATHER_API_URL',
        'https://marine-api.open-meteo.com/v1/marine'
    ),
    'weather_api_key' => env('CARGOTRACE_WEATHER_API_KEY'),
    'external_api_timeout' => (int) env('CARGOTRACE_EXTERNAL_API_TIMEOUT', 5),

    'ais' => [
        'driver' => env('CARGOTRACE_AIS_DRIVER', 'mock'),
        'api_url' => env('CARGOTRACE_AIS_API_URL', ''),
        'api_key' => env('CARGOTRACE_AIS_API_KEY', ''),
        'live_threshold_minutes' => (int) env('CARGOTRACE_AIS_LIVE_MINUTES', 15),
        'delayed_threshold_minutes' => (int) env('CARGOTRACE_AIS_DELAYED_MINUTES', 180),
        'stale_threshold_minutes' => (int) env('CARGOTRACE_AIS_STALE_MINUTES', 1440),
    ],

    'maritime_news' => [
        'cache_ttl_minutes' => (int) env('CARGOTRACE_MARITIME_NEWS_TTL_MINUTES', 60),
        'feeds' => [
            [
                'name' => 'gCaptain Maritime News',
                'url' => env('CARGOTRACE_MARITIME_NEWS_FEED_1', 'https://gcaptain.com/feed/'),
                'category' => 'SHIPPING_LANE',
            ],
            [
                'name' => 'Maritime Executive',
                'url' => env('CARGOTRACE_MARITIME_NEWS_FEED_2', 'https://maritime-executive.com/articles.rss'),
                'category' => 'PORT_OPERATIONS',
            ],
        ],
    ],
];
