<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ExternalWeatherService
{
    /**
     * Fetch operational marine and weather context for coordinates (not a delay predictor).
     *
     * @return array<string, mixed>|null
     */
    public function getConditionsForCoordinates(
        ?float $latitude,
        ?float $longitude,
        ?string $locationLabel = null
    ): ?array {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        if ($latitude === 0.0 && $longitude === 0.0) {
            return null;
        }

        $baseUrl = rtrim(
            (string) config('cargotrace.weather_api_url', 'https://api.open-meteo.com/v1/forecast'),
            '/'
        );

        if ($baseUrl === '') {
            return null;
        }

        $cacheKey = sprintf('cargotrace:maritime_weather:%.3f:%.3f', $latitude, $longitude);
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && ! empty($cached['available'])) {
            return [
                ...$cached,
                'is_cached' => true,
            ];
        }

        try {
            $timeout = (int) config('cargotrace.external_api_timeout', 5);
            $query = [
                'latitude' => round($latitude, 4),
                'longitude' => round($longitude, 4),
                'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m,wind_direction_10m,precipitation,weather_code',
                'timezone' => 'Asia/Jakarta',
            ];

            $apiKey = config('cargotrace.weather_api_key');

            if (is_string($apiKey) && $apiKey !== '') {
                $query['apikey'] = $apiKey;
            }

            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($baseUrl, $query);

            if (! $response->successful()) {
                return [
                    'available' => false,
                    'location' => $locationLabel,
                    'source' => 'Open-Meteo',
                    'is_cached' => false,
                    'error' => 'upstream_unavailable',
                ];
            }

            $current = $response->json('current');

            if (! is_array($current) || ! array_key_exists('temperature_2m', $current)) {
                return [
                    'available' => false,
                    'location' => $locationLabel,
                    'source' => 'Open-Meteo',
                    'is_cached' => false,
                    'error' => 'empty_payload',
                ];
            }

            $weatherCode = isset($current['weather_code']) ? (int) $current['weather_code'] : null;
            $marine = $this->fetchMarineMetrics($latitude, $longitude, $timeout);

            $payload = [
                'available' => true,
                'location' => $locationLabel,
                'temperature_c' => (float) $current['temperature_2m'],
                'humidity_pct' => isset($current['relative_humidity_2m']) ? (int) $current['relative_humidity_2m'] : null,
                'wind_speed_kmh' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
                'wind_direction_deg' => isset($current['wind_direction_10m']) ? (int) $current['wind_direction_10m'] : null,
                'precipitation_mm' => isset($current['precipitation']) ? (float) $current['precipitation'] : null,
                'wave_height_m' => $marine['wave_height_m'] ?? null,
                'wave_period_s' => $marine['wave_period_s'] ?? null,
                'weather_code' => $weatherCode,
                'condition_key' => $this->mapWeatherCode($weatherCode),
                'observed_at' => $current['time'] ?? null,
                'fetched_at' => now()->toIso8601String(),
                'is_cached' => false,
                'source' => 'Open-Meteo',
            ];

            // Cache only successful weather responses so transient upstream failures can recover on next load.
            Cache::put($cacheKey, $payload, now()->addMinutes(15));

            return $payload;
        } catch (Throwable) {
            return [
                'available' => false,
                'location' => $locationLabel,
                'source' => 'Open-Meteo',
                'is_cached' => false,
                'error' => 'connection_failed',
            ];
        }
    }

    /**
     * Collect port weather context for origin, destination, and transit stops of a maritime shipment.
     *
     * @return array<string, mixed>
     */
    public function getMaritimeWeatherForShipment(Shipment $shipment): array
    {
        $shipment->loadMissing(['originLocation', 'destinationLocation', 'voyage.stops.port']);

        $origin = $shipment->originLocation
            ? $this->getConditionsForCoordinates(
                $shipment->originLocation->latitude !== null ? (float) $shipment->originLocation->latitude : null,
                $shipment->originLocation->longitude !== null ? (float) $shipment->originLocation->longitude : null,
                $shipment->originLocation->name . ' (' . $shipment->originLocation->city . ')'
            )
            : null;

        $destination = $shipment->destinationLocation
            ? $this->getConditionsForCoordinates(
                $shipment->destinationLocation->latitude !== null ? (float) $shipment->destinationLocation->latitude : null,
                $shipment->destinationLocation->longitude !== null ? (float) $shipment->destinationLocation->longitude : null,
                $shipment->destinationLocation->city
            )
            : null;

        $transit = [];
        foreach ($shipment->voyage?->stops ?? [] as $stop) {
            if ($stop->stop_type !== 'TRANSIT' || ! $stop->port) {
                continue;
            }

            $cond = $this->getConditionsForCoordinates(
                $stop->port->latitude !== null ? (float) $stop->port->latitude : null,
                $stop->port->longitude !== null ? (float) $stop->port->longitude : null,
                $stop->port->city
            );

            if ($cond !== null) {
                $transit[] = $cond;
            }
        }

        return [
            'origin' => $origin,
            'destination' => $destination,
            'transit' => $transit,
        ];
    }

    /**
     * @return array{wave_height_m: float|null, wave_period_s: float|null}
     */
    private function fetchMarineMetrics(float $latitude, float $longitude, int $timeout): array
    {
        $marineUrl = rtrim((string) config('cargotrace.marine_weather_api_url', ''), '/');
        if ($marineUrl === '') {
            return ['wave_height_m' => null, 'wave_period_s' => null];
        }

        try {
            $resp = Http::timeout($timeout)->acceptJson()->get($marineUrl, [
                'latitude' => round($latitude, 4),
                'longitude' => round($longitude, 4),
                'current' => 'wave_height,wave_period',
            ]);

            if (! $resp->successful()) {
                return ['wave_height_m' => null, 'wave_period_s' => null];
            }

            $current = $resp->json('current');
            if (! is_array($current)) {
                return ['wave_height_m' => null, 'wave_period_s' => null];
            }

            return [
                'wave_height_m' => isset($current['wave_height']) ? (float) $current['wave_height'] : null,
                'wave_period_s' => isset($current['wave_period']) ? (float) $current['wave_period'] : null,
            ];
        } catch (Throwable) {
            return ['wave_height_m' => null, 'wave_period_s' => null];
        }
    }

    private function mapWeatherCode(?int $code): string
    {
        return match (true) {
            $code === 0 => 'clear',
            in_array($code, [1, 2, 3], true) => 'partly_cloudy',
            in_array($code, [45, 48], true) => 'fog',
            in_array($code, [51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82], true) => 'rain',
            in_array($code, [95, 96, 99], true) => 'thunderstorm',
            default => 'unknown',
        };
    }
}
