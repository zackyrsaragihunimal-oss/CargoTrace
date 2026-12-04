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
        <div style="display:grid; grid-template-columns:minmax(0,1.05fr) minmax(0,1fr); gap:14px; align-items:center;">
            <div class="ct-weather-main">
                <div class="ct-weather-icon-box ct-weather-tone-{{ $conditionKey }}" aria-hidden="true">
                    <x-ui.icon :name="$weatherIcon" :size="28" />
                </div>

                <div class="ct-weather-primary">
                    <strong class="ct-weather-temp ct-tabular" style="display:block; font-size:24px;">
                        {{ $weather['temperature_c'] ?? '-' }}&deg;C
                    </strong>
                    <span class="ct-pill ct-pill-sky" style="margin-top:4px;">
                        {{ __('shipments.weather.conditions.' . $conditionKey) }}
                    </span>
                </div>
            </div>

            <div style="display:flex; flex-direction:column; gap:6px; border-left:1px solid #EDF2EE; padding-left:14px;">
                <div style="display:flex; justify-content:space-between; gap:8px; font-size:12px;">
                    <span style="color:var(--ct-text-muted);">{{ __('shipments.weather.wind') }}</span>
                    <strong class="ct-tabular" style="color:var(--ct-navy);">
                        {{ $weather['wind_speed_kmh'] ?? '-' }} km/h
                        @if (isset($weather['wind_direction_deg']) && $weather['wind_direction_deg'] !== null)
                            ({{ $weather['wind_direction_deg'] }}&deg;)
                        @endif
                    </strong>
                </div>

                @if (isset($weather['wave_height_m']) && $weather['wave_height_m'] !== null)
                    <div style="display:flex; justify-content:space-between; gap:8px; font-size:12px;">
                        <span style="color:var(--ct-text-muted);">{{ __('maritime.ports.wave_height') }}</span>
                        <strong class="ct-tabular" style="color:var(--ct-navy);">{{ $weather['wave_height_m'] }} m</strong>
                    </div>
                @endif

                @if (isset($weather['humidity_pct']) && $weather['humidity_pct'] !== null)
                    <div style="display:flex; justify-content:space-between; gap:8px; font-size:12px;">
                        <span style="color:var(--ct-text-muted);">{{ __('maritime.ports.humidity') }}</span>
                        <strong class="ct-tabular" style="color:var(--ct-navy);">{{ $weather['humidity_pct'] }}%</strong>
                    </div>
                @endif
            </div>
        </div>

        <div style="margin-top:10px; padding-top:8px; border-top:1px solid #EDF2EE; text-align:center; font-size:11px; color:var(--ct-text-light);">
            {{ __('shipments.weather.observed_at') }}: <strong class="ct-tabular" style="color:var(--ct-text-muted);">{{ $weather['observed_at'] ?? '-' }}</strong>
            &middot; {{ $weather['source'] ?? 'Open-Meteo' }}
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
