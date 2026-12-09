<?php

return [
    'demo_password' => env('CARGOTRACE_DEMO_PASSWORD') ?: 'CargoTraceDemo#2026',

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
        'offline_threshold_hours' => (int) env('CARGOTRACE_AIS_OFFLINE_HOURS', 24),

        'openwaters' => [
            'rest_url' => rtrim(
                (string) env(
                    'CARGOTRACE_OPENWATERS_REST_URL',
                    'https://ais.openwaters.io/v1'
                ),
                '/'
            ),

            'ws_url' => (string) env(
                'CARGOTRACE_OPENWATERS_WS_URL',
                'wss://ais.openwaters.io/v1/stream'
            ),

            'tiles_json_url' => rtrim(
                (string) env(
                    'CARGOTRACE_OPENWATERS_TILES_URL',
                    'https://ais.openwaters.io/v1/vessels/tiles.json'
                ),
                '/'
            ),

            'stats_url' => rtrim(
                (string) env(
                    'CARGOTRACE_OPENWATERS_STATS_URL',
                    'https://ais.openwaters.io/v1/stats'
                ),
                '/'
            ),

            'tiles_json_cache_seconds' => max(60, (int) env('CARGOTRACE_OPENWATERS_TILES_JSON_CACHE_SECONDS', 300)),

            'tile_cache_seconds' => max(10, (int) env('CARGOTRACE_OPENWATERS_TILE_CACHE_SECONDS', 10)),

            'user_agent' => (string) env(
                'CARGOTRACE_AIS_USER_AGENT',
                'CargoTrace-Maritime/1.0 (+https://github.com/zackyrsaragihunimal-oss/CargoTrace)'
            ),

            // Waktu maksimum menunggu respons dari Open Waters.
            'timeout_seconds' => (int) env(
                'CARGOTRACE_OPENWATERS_TIMEOUT',
                30
            ),

            // Waktu maksimum untuk membangun koneksi.
            'connect_timeout_seconds' => (int) env(
                'CARGOTRACE_OPENWATERS_CONNECT_TIMEOUT',
                5
            ),

            'max_age' => (string) env(
                'CARGOTRACE_OPENWATERS_MAX_AGE',
                '24h'
            ),

            'reconnect_initial_seconds' => 3,
            'reconnect_max_seconds' => 120,
            'ping_interval_seconds' => 30,

            'corridor_bboxes' => [
                'malaka_singapura_batam' => [0.95, 103.50, 1.48, 104.35],
                'tanjung_priok' => [-6.25, 106.60, -5.80, 107.15],
                'tanjung_emas' => [-7.05, 110.20, -6.70, 110.60],
                'tanjung_perak' => [-7.35, 112.40, -6.90, 113.00],
                'banjarmasin' => [-3.60, 114.25, -3.05, 114.85],
                'palembang' => [-3.25, 104.50, -2.65, 105.10],
                'benoa_bali' => [-8.95, 115.00, -8.45, 115.55],
            ],
        ],
    ],

    'maritime_news' => [
        'cache_ttl_minutes' => (int) env(
            'CARGOTRACE_MARITIME_NEWS_TTL_MINUTES',
            5
        ),

        'sync_interval_minutes' => (int) env(
            'CARGOTRACE_MARITIME_NEWS_SYNC_MINUTES',
            5
        ),

        'delayed_threshold_minutes' => (int) env(
            'CARGOTRACE_MARITIME_NEWS_DELAYED_MINUTES',
            30
        ),

        'max_items_per_feed' => (int) env(
            'CARGOTRACE_MARITIME_NEWS_MAX_ITEMS',
            15
        ),

        'user_agent' => (string) env(
            'CARGOTRACE_MARITIME_NEWS_USER_AGENT',
            'CargoTrace-Maritime/1.0 (+https://github.com/zackyrsaragihunimal-oss/CargoTrace)'
        ),

        'feeds' => [
            [
                'key' => 'gcaptain',
                'name' => 'gCaptain Maritime News',
                'url' => env(
                    'CARGOTRACE_MARITIME_NEWS_FEED_1',
                    'https://gcaptain.com/feed/'
                ),
                'category' => 'SHIPPING_LANE',
            ],

            [
                'key' => 'maritime_executive',
                'name' => 'The Maritime Executive',
                'url' => env(
                    'CARGOTRACE_MARITIME_NEWS_FEED_2',
                    'https://maritime-executive.com/articles.rss'
                ),
                'category' => 'PORT_OPERATIONS',
            ],
        ],
    ],
];
