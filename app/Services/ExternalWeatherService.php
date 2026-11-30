<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ExternalWeatherService
{
    /**
     * Mengambil ringkasan cuaca informasional untuk koordinat tujuan/lokasi shipment.
     * Data cuaca bersifat konteks operasional (bukan prediksi keterlambatan).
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

        $cacheKey = sprintf('cargotrace:weather:%.3f:%.3f', $latitude, $longitude);

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use (
            $baseUrl,
            $latitude,
            $longitude,
            $locationLabel
        ) {
            try {
                $query = [
                    'latitude' => round($latitude, 4),
                    'longitude' => round($longitude, 4),
                    'current' => 'temperature_2m,wind_speed_10m,weather_code',
                    'timezone' => 'Asia/Jakarta',
                ];

                $apiKey = config('cargotrace.weather_api_key');

                if (is_string($apiKey) && $apiKey !== '') {
                    $query['apikey'] = $apiKey;
                }

                $response = Http::timeout((int) config('cargotrace.external_api_timeout', 5))
                    ->acceptJson()
                    ->get($baseUrl, $query);

                if (! $response->successful()) {
                    return [
                        'available' => false,
                        'location' => $locationLabel,
                        'source' => 'Open-Meteo',
                        'error' => 'upstream_unavailable',
                    ];
                }

                $current = $response->json('current');

                if (! is_array($current) || ! array_key_exists('temperature_2m', $current)) {
                    return [
                        'available' => false,
                        'location' => $locationLabel,
                        'source' => 'Open-Meteo',
                        'error' => 'empty_payload',
                    ];
                }

                $weatherCode = isset($current['weather_code']) ? (int) $current['weather_code'] : null;

                return [
                    'available' => true,
                    'location' => $locationLabel,
                    'temperature_c' => (float) $current['temperature_2m'],
                    'wind_speed_kmh' => isset($current['wind_speed_10m'])
                        ? (float) $current['wind_speed_10m']
                        : null,
                    'weather_code' => $weatherCode,
                    'condition_key' => $this->mapWeatherCode($weatherCode),
                    'observed_at' => $current['time'] ?? null,
                    'source' => 'Open-Meteo',
                ];
            } catch (Throwable) {
                return [
                    'available' => false,
                    'location' => $locationLabel,
                    'source' => 'Open-Meteo',
                    'error' => 'request_failed',
                ];
            }
        });
    }

    private function mapWeatherCode(?int $code): string
    {
        return match (true) {
            $code === 0 => 'clear',
            in_array($code, [1, 2, 3], true) => 'partly_cloudy',
            in_array($code, [45, 48], true) => 'fog',
            in_array($code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => 'rain',
            in_array($code, [95, 96, 99], true) => 'thunderstorm',
            default => 'unknown',
        };
    }
}
