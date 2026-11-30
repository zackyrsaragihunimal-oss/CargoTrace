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
    'weather_api_key' => env('CARGOTRACE_WEATHER_API_KEY'),
    'external_api_timeout' => (int) env('CARGOTRACE_EXTERNAL_API_TIMEOUT', 5),
];
