<?php

namespace App\Services\Ais;

use App\Models\Vessel;
use App\Models\Voyage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OpenWatersAisProvider implements AisProviderInterface
{
    public function __construct(
        private OpenWatersPayloadMapper $mapper
    ) {
    }

    public function providerName(): string
    {
        return 'OPEN_WATERS_AIS';
    }

    public function fetchPosition(Vessel $vessel, ?Voyage $activeVoyage = null): ?array
    {
        $outcome = $this->fetchVesselOutcome($vessel, $activeVoyage);

        return $outcome['position'] ?? null;
    }

    /**
     * Query the Open Waters single-vessel REST snapshot endpoint with full status outcome.
     *
     * @return array{
     *     outcome: string,
     *     reason: string,
     *     position: array<string, mixed>|null,
     *     attribution: string|null
     * }
     */
    public function fetchVesselOutcome(Vessel $vessel, ?Voyage $activeVoyage = null): array
    {
        $mmsi = $this->mapper->normalizeMmsi($vessel->mmsi);

        if ($mmsi === null) {
            return [
                'outcome' => 'NO_COVERAGE',
                'reason' => 'OPENWATERS_INVALID_MMSI',
                'position' => null,
                'attribution' => null,
            ];
        }

        $restUrl = rtrim(
            (string) config(
                'cargotrace.ais.openwaters.rest_url',
                'https://ais.openwaters.io/v1'
            ),
            '/'
        );

        if ($restUrl === '') {
            return [
                'outcome' => 'UNAVAILABLE',
                'reason' => 'OPENWATERS_UNAVAILABLE',
                'position' => null,
                'attribution' => null,
            ];
        }

        try {
            $response = $this->httpClient()->get("{$restUrl}/vessels/{$mmsi}");
        } catch (Throwable $exception) {
            Log::warning('Open Waters AIS REST request failed', [
                'mmsi' => $mmsi,
                'error' => self::scrubSecrets($exception->getMessage()),
            ]);

            return [
                'outcome' => 'UNAVAILABLE',
                'reason' => 'OPENWATERS_CONNECTION_ERROR',
                'position' => null,
                'attribution' => null,
            ];
        }

        $status = $response->status();

        if ($status === 404) {
            return [
                'outcome' => 'NO_COVERAGE',
                'reason' => 'OPENWATERS_UNKNOWN_VESSEL',
                'position' => null,
                'attribution' => null,
            ];
        }

        if ($status === 401 || $status === 403) {
            return [
                'outcome' => 'AWAITING_API_KEY',
                'reason' => 'OPENWATERS_AUTH_REQUIRED',
                'position' => null,
                'attribution' => null,
            ];
        }

        if ($status === 429) {
            return [
                'outcome' => 'UNAVAILABLE',
                'reason' => 'OPENWATERS_RATE_LIMITED',
                'position' => null,
                'attribution' => null,
            ];
        }

        if (! $response->successful()) {
            return [
                'outcome' => 'UNAVAILABLE',
                'reason' => 'OPENWATERS_HTTP_ERROR',
                'position' => null,
                'attribution' => null,
            ];
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return [
                'outcome' => 'UNAVAILABLE',
                'reason' => 'OPENWATERS_INVALID_RESPONSE',
                'position' => null,
                'attribution' => null,
            ];
        }

        $mapped = $this->mapper->mapRestFeature($payload);

        if ($mapped === null) {
            return [
                'outcome' => 'NO_COVERAGE',
                'reason' => 'OPENWATERS_NO_POSITION',
                'position' => null,
                'attribution' => $this->mapper->resolveAttribution(
                    $payload['attribution'] ?? null,
                    null
                ),
            ];
        }

        if ($activeVoyage !== null) {
            $mapped['voyage_id'] = $activeVoyage->id;
        }

        return [
            'outcome' => 'FOUND',
            'reason' => 'OPENWATERS_OK',
            'position' => $mapped,
            'attribution' => $mapped['attribution'] ?? null,
        ];
    }

    /**
     * Query the Open Waters area snapshot endpoint within tier bounding-box limits.
     *
     * @param array{0: float|int, 1: float|int, 2: float|int, 3: float|int} $bbox
     * @param array<int, string> $mmsis
     *
     * @return array{
     *     ok: bool,
     *     reason: string,
     *     vessels: array<int, array<string, mixed>>,
     *     attribution: array<string, string>
     * }
     */
    public function fetchAreaSnapshot(
        array $bbox,
        ?string $maxAge = null,
        array $mmsis = []
    ): array {
        $maxArea = $this->hasApiKey() ? 400.0 : 100.0;
        $area = $this->mapper->bboxAreaSqDeg($bbox);

        if ($area <= 0.0 || $area > $maxArea) {
            return [
                'ok' => false,
                'reason' => 'OPENWATERS_BBOX_LIMIT_EXCEEDED',
                'vessels' => [],
                'attribution' => [],
            ];
        }

        $restUrl = rtrim(
            (string) config(
                'cargotrace.ais.openwaters.rest_url',
                'https://ais.openwaters.io/v1'
            ),
            '/'
        );

        $query = [
            'bbox' => implode(
                ',',
                array_map(
                    fn ($v) => (string) ((float) $v),
                    $bbox
                )
            ),
            'max_age' => $maxAge ?? (string) config(
                'cargotrace.ais.openwaters.max_age',
                '24h'
            ),
        ];

        $validMmsis = array_values(array_filter(array_map(
            fn ($item) => $this->mapper->normalizeMmsi($item),
            $mmsis
        )));

        if (! empty($validMmsis)) {
            $mmsiCap = $this->hasApiKey() ? 50 : 10;
            $query['mmsi'] = implode(
                ',',
                array_slice($validMmsis, 0, $mmsiCap)
            );
        }

        try {
            $response = $this->httpClient()->get(
                "{$restUrl}/vessels",
                $query
            );
        } catch (Throwable $exception) {
            Log::warning('Open Waters AIS area snapshot failed', [
                'error' => self::scrubSecrets($exception->getMessage()),
            ]);

            return [
                'ok' => false,
                'reason' => 'OPENWATERS_CONNECTION_ERROR',
                'vessels' => [],
                'attribution' => [],
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'reason' => $response->status() === 429
                    ? 'OPENWATERS_RATE_LIMITED'
                    : 'OPENWATERS_HTTP_ERROR',
                'vessels' => [],
                'attribution' => [],
            ];
        }

        $payload = $response->json();

        if (
            ! is_array($payload)
            || ! is_array($payload['features'] ?? null)
        ) {
            return [
                'ok' => false,
                'reason' => 'OPENWATERS_INVALID_RESPONSE',
                'vessels' => [],
                'attribution' => [],
            ];
        }

        $collectionAttr = is_array($payload['attribution'] ?? null)
            ? $payload['attribution']
            : [];

        $mapped = [];

        foreach ($payload['features'] as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $item = $this->mapper->mapRestFeature(
                $feature,
                $collectionAttr
            );

            if ($item !== null) {
                $mapped[] = $item;
            }
        }

        return [
            'ok' => true,
            'reason' => empty($mapped)
                ? 'OPENWATERS_NO_COVERAGE'
                : 'OPENWATERS_OK',
            'vessels' => $mapped,
            'attribution' => $collectionAttr,
        ];
    }

    public function hasApiKey(): bool
    {
        return trim(
            (string) config('cargotrace.ais.api_key', '')
        ) !== '';
    }

    public static function scrubSecrets(string $message): string
    {
        $apiKey = trim(
            (string) config('cargotrace.ais.api_key', '')
        );

        if ($apiKey !== '') {
            $message = str_replace(
                $apiKey,
                '[REDACTED]',
                $message
            );
        }

        return preg_replace(
            '/Bearer\s+[A-Za-z0-9._\-]+/i',
            'Bearer [REDACTED]',
            $message
        ) ?? $message;
    }

    private function httpClient(): PendingRequest
    {
        $timeout = max(
            2,
            (int) config(
                'cargotrace.ais.openwaters.timeout_seconds',
                30
            )
        );

        $connectTimeout = max(
            2,
            (int) config(
                'cargotrace.ais.openwaters.connect_timeout_seconds',
                5
            )
        );

        $userAgent = trim(
            (string) config(
                'cargotrace.ais.openwaters.user_agent',
                'CargoTrace-Maritime/1.0 (+https://github.com/zackyrsaragihunimal-oss/CargoTrace)'
            )
        );

        $client = Http::connectTimeout($connectTimeout)
            ->timeout($timeout)
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => $userAgent !== ''
                    ? $userAgent
                    : 'CargoTrace-Maritime/1.0',
            ]);

        $apiKey = trim(
            (string) config('cargotrace.ais.api_key', '')
        );

        if ($apiKey !== '') {
            $client = $client->withToken($apiKey);
        }

        return $client;
    }
}
