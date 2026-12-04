<?php

namespace App\Services\Ais;

use App\Models\Vessel;
use App\Models\Voyage;
use Illuminate\Support\Facades\Http;
use Throwable;

class UnconfiguredAisProvider implements AisProviderInterface
{
    public function providerName(): string
    {
        return 'EXTERNAL_AIS';
    }

    /**
     * Query an external AIS provider only when explicitly configured with URL and API key.
     * Never invents telemetry when API credentials are missing.
     *
     * @return array<string, mixed>|null
     */
    public function fetchPosition(Vessel $vessel, ?Voyage $activeVoyage = null): ?array
    {
        $apiUrl = trim((string) config('cargotrace.ais.api_url', ''));
        $apiKey = trim((string) config('cargotrace.ais.api_key', ''));

        if ($apiUrl === '' || $apiKey === '') {
            return null;
        }

        try {
            $response = Http::timeout((int) config('cargotrace.external_api_timeout', 5))
                ->acceptJson()
                ->withToken($apiKey)
                ->get($apiUrl, [
                    'imo' => $vessel->imo_number,
                    'mmsi' => $vessel->mmsi,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json('data') ?? $response->json();

            if (! is_array($payload) || ! isset($payload['latitude'], $payload['longitude'])) {
                return null;
            }

            return [
                'vessel_id' => $vessel->id,
                'voyage_id' => $activeVoyage?->id,
                'latitude' => (float) $payload['latitude'],
                'longitude' => (float) $payload['longitude'],
                'speed_knots' => isset($payload['speed_knots']) ? (float) $payload['speed_knots'] : null,
                'course_deg' => isset($payload['course_deg']) ? (float) $payload['course_deg'] : null,
                'heading_deg' => isset($payload['heading_deg']) ? (int) $payload['heading_deg'] : null,
                'nav_status' => $payload['nav_status'] ?? 'Under way using engine',
                'source_provider' => 'EXTERNAL_AIS',
                'is_mock' => false,
                'observed_at' => $payload['observed_at'] ?? now(),
                'raw_payload' => $payload,
            ];
        } catch (Throwable) {
            return null;
        }
    }
}
