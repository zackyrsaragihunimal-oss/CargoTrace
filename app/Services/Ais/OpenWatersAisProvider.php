<?php

namespace App\Services\Ais;

use App\Models\Vessel;
use App\Models\Voyage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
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

    /**
     * Fetch and cache Open Waters TileJSON (respecting 300s upstream TTL), rewriting tiles URLs to same-origin proxy.
     *
     * @return array{available: bool, status: string, tilejson?: array<string, mixed>, error?: string}
     */
    public function fetchTileJson(string $proxyTileTemplate): array
    {
        $cacheKey = 'cargotrace:openwaters:tilejson:' . md5($proxyTileTemplate);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['available']) && ! empty($cached['tilejson'])) {
            return $cached;
        }

        $url = trim((string) config('cargotrace.ais.openwaters.tiles_json_url', 'https://ais.openwaters.io/v1/vessels/tiles.json'));
        if ($url === '') {
            return ['available' => false, 'status' => 'UNAVAILABLE', 'error' => 'MISSING_TILES_URL'];
        }

        try {
            $response = $this->httpClient()->get($url);
        } catch (Throwable $exception) {
            Log::warning('Open Waters TileJSON fetch failed', ['error' => self::scrubSecrets($exception->getMessage())]);

            return ['available' => false, 'status' => 'UNAVAILABLE', 'error' => 'CONNECTION_ERROR'];
        }

        if ($response->status() === 429) {
            return ['available' => false, 'status' => 'RATE_LIMITED', 'error' => 'RATE_LIMITED'];
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload) || empty($payload['tiles']) || ! is_array($payload['tiles'])) {
            return ['available' => false, 'status' => 'UNAVAILABLE', 'error' => 'INVALID_TILEJSON'];
        }

        $upstreamTemplate = (string) ($payload['tiles'][0] ?? 'https://ais.openwaters.io/v1/vessels/tiles/{z}/{x}/{y}');
        Cache::put('cargotrace:openwaters:upstream_tile_template', $upstreamTemplate, now()->addSeconds(
            (int) config('cargotrace.ais.openwaters.tiles_json_cache_seconds', 300)
        ));

        $payload['tiles'] = [$proxyTileTemplate];
        $payload['minzoom'] = isset($payload['minzoom']) ? (int) $payload['minzoom'] : 0;
        $payload['maxzoom'] = isset($payload['maxzoom']) ? min(14, (int) $payload['maxzoom']) : 14;
        $payload['attribution'] = '<a href="https://openwaters.io/ais/#license" target="_blank" rel="noopener noreferrer">Open Waters AIS</a>';

        $result = [
            'available' => true,
            'status' => 'ACTIVE',
            'tilejson' => $payload,
        ];

        Cache::put($cacheKey, $result, now()->addSeconds(
            (int) config('cargotrace.ais.openwaters.tiles_json_cache_seconds', 300)
        ));

        return $result;
    }

    /**
     * Fetch and cache a single binary Mapbox Vector Tile (.mvt) respecting provider 10s cache interval.
     * Binary payloads are base64-encoded in cache so database cache drivers remain UTF-8 safe.
     *
     * @return array{ok: bool, http_status: int, empty?: bool, content_type?: string, body?: string, error?: string}
     */
    public function fetchVectorTile(int $z, int $x, int $y): array
    {
        if ($z < 0 || $z > 14) {
            return ['ok' => false, 'http_status' => 404, 'error' => 'ZOOM_OUT_OF_RANGE'];
        }

        $maxIndex = (1 << $z) - 1;
        if ($x < 0 || $y < 0 || $x > $maxIndex || $y > $maxIndex) {
            return ['ok' => false, 'http_status' => 404, 'error' => 'TILE_OUT_OF_BOUNDS'];
        }

        $ttl = max(10, (int) config('cargotrace.ais.openwaters.tile_cache_seconds', 10));
        $cacheKey = "cargotrace:openwaters:mvt:{$z}:{$x}:{$y}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['ok'])) {
            return [
                'ok' => true,
                'http_status' => ! empty($cached['empty']) ? 204 : 200,
                'empty' => ! empty($cached['empty']),
                'content_type' => (string) ($cached['content_type'] ?? 'application/vnd.mapbox-vector-tile'),
                'body' => ! empty($cached['b64']) ? (base64_decode((string) $cached['b64'], true) ?: '') : '',
            ];
        }

        $template = (string) Cache::get(
            'cargotrace:openwaters:upstream_tile_template',
            'https://ais.openwaters.io/v1/vessels/tiles/{z}/{x}/{y}'
        );
        $tileUrl = str_replace(['{z}', '{x}', '{y}'], [(string) $z, (string) $x, (string) $y], $template);

        try {
            $response = $this->httpClient()
                ->withHeaders(['Accept' => 'application/vnd.mapbox-vector-tile, application/x-protobuf, */*'])
                ->get($tileUrl);
        } catch (Throwable $exception) {
            Log::warning('Open Waters MVT tile fetch failed', ['z' => $z, 'x' => $x, 'y' => $y, 'error' => self::scrubSecrets($exception->getMessage())]);

            return ['ok' => false, 'http_status' => 503, 'error' => 'CONNECTION_ERROR'];
        }

        $status = $response->status();
        if ($status === 429) {
            return ['ok' => false, 'http_status' => 429, 'error' => 'RATE_LIMITED'];
        }

        if ($status === 204) {
            Cache::put($cacheKey, ['ok' => true, 'empty' => true], now()->addSeconds($ttl));

            return ['ok' => true, 'http_status' => 204, 'empty' => true, 'content_type' => 'application/vnd.mapbox-vector-tile', 'body' => ''];
        }

        $body = $response->body();
        if (! $response->successful() || $body === '') {
            return ['ok' => false, 'http_status' => 503, 'error' => 'UPSTREAM_UNAVAILABLE'];
        }

        $contentType = $response->header('Content-Type') ?: 'application/vnd.mapbox-vector-tile';
        Cache::put($cacheKey, [
            'ok' => true,
            'empty' => false,
            'content_type' => $contentType,
            'b64' => base64_encode($body),
        ], now()->addSeconds($ttl));

        return [
            'ok' => true,
            'http_status' => 200,
            'empty' => false,
            'content_type' => $contentType,
            'body' => $body,
        ];
    }

    /**
     * Fetch global Open Waters network stats (cached 30s, never caching upstream failures).
     *
     * @return array<string, mixed>
     */
    public function fetchNetworkStats(): array
    {
        $cacheKey = 'cargotrace:openwaters:network_stats';
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['available'])) {
            return $cached;
        }

        $url = trim((string) config('cargotrace.ais.openwaters.stats_url', 'https://ais.openwaters.io/v1/stats'));
        if ($url === '') {
            return ['available' => false, 'status' => 'UNAVAILABLE', 'error' => 'MISSING_STATS_URL'];
        }

        try {
            $response = $this->httpClient()->get($url);
        } catch (Throwable $exception) {
            Log::warning('Open Waters stats fetch failed', ['error' => self::scrubSecrets($exception->getMessage())]);

            return ['available' => false, 'status' => 'UNAVAILABLE', 'error' => 'CONNECTION_ERROR'];
        }

        if ($response->status() === 429) {
            return ['available' => false, 'status' => 'RATE_LIMITED', 'error' => 'RATE_LIMITED'];
        }

        $data = $response->json();
        if (! $response->successful() || ! is_array($data)) {
            return ['available' => false, 'status' => 'UNAVAILABLE', 'error' => 'UPSTREAM_UNAVAILABLE'];
        }

        $summary = [
            'available' => true,
            'status' => 'ACTIVE',
            'active_vessels' => (int) ($data['vessels']['active'] ?? 0),
            'vessels_with_position' => (int) ($data['vessels']['with_position'] ?? 0),
            'total_vessels' => (int) ($data['vessels']['total'] ?? 0),
            'active_stations' => (int) ($data['stations']['active'] ?? 0),
            'total_stations' => (int) ($data['stations']['total'] ?? 0),
            'events_per_second' => isset($data['events']['per_second']) ? round((float) $data['events']['per_second'], 1) : null,
            'provider_time' => $data['time'] ?? null,
            'fetched_at' => now()->toIso8601String(),
            'fetched_at_human' => now()->format('d M Y H:i:s'),
            'attribution' => 'Open Waters AIS (https://openwaters.io/ais/#license)',
        ];

        Cache::put($cacheKey, $summary, now()->addSeconds(30));

        return $summary;
    }

    /**
     * Fetch a single real vessel snapshot from Open Waters REST by validated 9-digit MMSI.
     * Only persists if an existing master Vessel matches exact MMSI (never by name alone).
     *
     * @return array<string, mixed>
     */
    public function fetchSingleVesselSnapshot(string $rawMmsi): array
    {
        $mmsi = $this->mapper->normalizeMmsi($rawMmsi);
        if ($mmsi === null) {
            return ['available' => false, 'status' => 'UNAVAILABLE', 'reason' => 'INVALID_MMSI'];
        }

        $cacheKey = "cargotrace:openwaters:vessel:{$mmsi}";
        $payload = Cache::get($cacheKey);
        if (! is_array($payload)) {
            $dummyVessel = new Vessel(['mmsi' => $mmsi]);
            $outcome = $this->fetchVesselOutcome($dummyVessel, null);
            if (($outcome['outcome'] ?? '') !== 'FOUND' || ! is_array($outcome['position'] ?? null)) {
                return [
                    'available' => false,
                    'status' => in_array($outcome['outcome'] ?? '', ['UNAVAILABLE', 'RATE_LIMITED'], true) ? 'UNAVAILABLE' : 'NO_COVERAGE',
                    'reason' => $outcome['reason'] ?? 'OPENWATERS_NO_POSITION',
                    'attribution' => $outcome['attribution'] ?? 'Open Waters AIS (https://openwaters.io/ais/#license)',
                ];
            }

            $pos = $outcome['position'];
            $raw = is_array($pos['raw_payload'] ?? null) ? $pos['raw_payload'] : [];
            $aisService = app(\App\Services\AisService::class);
            $matchedVessel = Vessel::query()->where('mmsi', $mmsi)->first();
            $persisted = false;

            if ($matchedVessel !== null) {
                $activeVoyage = $matchedVessel->voyages()
                    ->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])
                    ->latest('scheduled_departure_at')
                    ->first();
                $aisService->persistTelemetry($matchedVessel, $pos, $activeVoyage);
                $persisted = true;
                $matchedName = $matchedVessel->name;
            } else {
                $matchedName = null;
            }

            $observedAt = $pos['observed_at'] instanceof \Carbon\CarbonInterface
                ? $pos['observed_at']
                : \Carbon\Carbon::parse((string) $pos['observed_at']);

            $payload = [
                'available' => true,
                'status' => $aisService->classifyDisplayStatus($observedAt, false, true),
                'mmsi' => $mmsi,
                'name' => $raw['vessel_name'] ?? null,
                'imo' => $raw['imo'] ?? null,
                'callsign' => $raw['callsign'] ?? null,
                'flag' => $raw['flag'] ?? null,
                'destination' => $raw['destination'] ?? null,
                'latitude' => (float) $pos['latitude'],
                'longitude' => (float) $pos['longitude'],
                'speed_knots' => $pos['speed_knots'],
                'course_deg' => $pos['course_deg'],
                'heading_deg' => $pos['heading_deg'],
                'nav_status' => $pos['nav_status'],
                'source_provider' => 'OPEN_WATERS_AIS',
                'upstream_source' => $pos['upstream_source'] ?? ($raw['source'] ?? null),
                'station' => $raw['station'] ?? null,
                'attribution' => $pos['attribution'] ?? 'Open Waters AIS (https://openwaters.io/ais/#license)',
                'observed_at' => $observedAt->toIso8601String(),
                'observed_at_human' => $observedAt->format('d M Y H:i:s'),
                'matched_fleet_vessel' => $matchedName,
                'persisted_to_db' => $persisted,
            ];

            Cache::put($cacheKey, $payload, now()->addSeconds(15));
        }

        return $payload;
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
