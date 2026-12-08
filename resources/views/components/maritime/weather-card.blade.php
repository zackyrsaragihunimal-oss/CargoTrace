@props([
    'weather' => null,
    'title' => null,
])

@php
    $isAvailable = !empty($weather) && !empty($weather['available']);
    $conditionKey = $weather['condition_key'] ?? 'unknown';
    $weatherIcon = match ($conditionKey) {
        'clear' => 'weather-clear',
        'rain', 'thunderstorm' => 'weather-rain',
        default => 'weather',
    };
@endphp

<article class="ct-weather-card">
    <div class="ct-weather-top">
        <span class="ct-weather-eyebrow">{{ $title ?? __('maritime.ports.weather_title') }}</span>
        @if ($isAvailable && !empty($weather['location']))
            <span class="ct-pill ct-pill-navy">{{ $weather['location'] }}</span>
        @endif
    </div>

    @if ($isAvailable)
        <div class="ct-weather-grid">
            <div class="ct-weather-main">
                <div class="ct-weather-icon-box ct-weather-tone-{{ $conditionKey }}" aria-hidden="true">
                    <x-ui.icon :name="$weatherIcon" :size="26" />
                </div>

                <div class="ct-weather-primary">
                    <strong class="ct-weather-temp ct-tabular">
                        {{ $weather['temperature_c'] ?? '-' }}&deg;C
                    </strong>
                    <span class="ct-pill ct-pill-sky">
                        {{ __('shipments.weather.conditions.' . $conditionKey) }}
                    </span>
                </div>
            </div>

            <div class="ct-weather-kv-list">
                <div class="ct-weather-kv">
                    <span>{{ __('shipments.weather.wind') }}</span>
                    <strong class="ct-tabular">{{ $weather['wind_speed_kmh'] ?? '-' }}&nbsp;km/h{!! isset($weather['wind_direction_deg']) && $weather['wind_direction_deg'] !== null ? ' (' . e($weather['wind_direction_deg']) . '&deg;)' : '' !!}</strong>
                </div>

                @if (isset($weather['wave_height_m']) && $weather['wave_height_m'] !== null)
                    <div class="ct-weather-kv">
                        <span>{{ __('maritime.ports.wave_height') }}</span>
                        <strong class="ct-tabular">{{ $weather['wave_height_m'] }}&nbsp;m</strong>
                    </div>
                @endif

                @if (isset($weather['humidity_pct']) && $weather['humidity_pct'] !== null)
                    <div class="ct-weather-kv">
                        <span>{{ __('maritime.ports.humidity') }}</span>
                        <strong class="ct-tabular">{{ $weather['humidity_pct'] }}%</strong>
                    </div>
                @endif
            </div>
        </div>

        <div class="ct-weather-footer">
            <span>{{ __('shipments.weather.observed_at') }}: <strong class="ct-tabular">{{ $weather['observed_at'] ?? '-' }}</strong></span>
            <span>
                {{ $weather['source'] ?? 'Open-Meteo' }}
                &middot;
                {{ !empty($weather['is_cached']) ? __('shipments.weather.cached_badge') : __('shipments.weather.live_badge') }}
            </span>
        </div>
    @else
        <div class="ct-weather-main">
            <div class="ct-weather-icon-box ct-weather-tone-offline" aria-hidden="true">
                <x-ui.icon name="weather" :size="26" />
            </div>
            <div class="ct-weather-primary">
                <div class="ct-weather-offline-title">{{ __('shipments.weather.unavailable') }}</div>
                <div class="ct-weather-location">{{ $weather['location'] ?? __('maritime.ui.weather_offline_hint') }}</div>
            </div>
        </div>
    @endif
</article>
