<?php

namespace App\Services;

use App\Models\Vessel;
use App\Models\VesselPosition;
use App\Models\Voyage;
use App\Services\Ais\AisProviderInterface;
use App\Services\Ais\MockAisProvider;
use App\Services\Ais\OpenWatersAisProvider;
use App\Services\Ais\OpenWatersPayloadMapper;
use App\Services\Ais\UnconfiguredAisProvider;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AisService
{
    public const WORKER_STATUS_CACHE_KEY = 'cargotrace:ais:worker_status';

    public const WORKER_LOCK_KEY = 'cargotrace:ais:stream_worker_lock';

    public const CORRIDOR_SNAPSHOT_CACHE_KEY = 'cargotrace:ais:corridor_snapshot';

    public function __construct(
        private MockAisProvider $mockProvider,
        private UnconfiguredAisProvider $externalProvider,
        private OpenWatersAisProvider $openWatersProvider,
        private OpenWatersPayloadMapper $openWatersMapper
    ) {
    }

    /**
     * Get vessel AIS position status without inventing coordinates or altering shipment/voyage states.
     *
     * @return array<string, mixed>
     */
    public function getVesselStatus(Vessel $vessel, ?Voyage $activeVoyage = null, bool $refresh = false): array
    {
        $driver = $this->activeDriver();
        $apiKey = trim((string) config('cargotrace.ais.api_key', ''));

        if ($driver === 'disabled') {
            return $this->emptyStatusPayload(
                vessel: $vessel,
                feedStatus: 'UNAVAILABLE',
                reason: 'DRIVER_DISABLED',
                sourceProvider: null,
                isMock: false,
            );
        }

        if ($driver === 'mock') {
            return $this->resolveMockStatus($vessel, $activeVoyage, $refresh);
        }

        if ($driver === 'openwaters') {
            return $this->resolveOpenWatersStatus($vessel, $activeVoyage, $refresh);
        }

        return $this->resolveCustomExternalStatus($vessel, $activeVoyage, $driver, $apiKey, $refresh);
    }

    public function classifyFreshness(CarbonInterface|DateTimeInterface|string|null $observedAt): string
    {
        if ($observedAt === null || $observedAt === '') {
            return 'UNAVAILABLE';
        }

        $timestamp = $observedAt instanceof CarbonInterface
            ? $observedAt->copy()
            : Carbon::parse($observedAt);

        $minutes = max(0, (int) $timestamp->diffInMinutes(now()));

        $liveLimit = (int) config('cargotrace.ais.live_threshold_minutes', 15);
        $delayedLimit = (int) config('cargotrace.ais.delayed_threshold_minutes', 180);
        $staleLimit = (int) config('cargotrace.ais.stale_threshold_minutes', 1440);

        if ($minutes <= $liveLimit) {
            return 'LIVE';
        }

        if ($minutes <= $delayedLimit) {
            return 'DELAYED';
        }

        if ($minutes <= $staleLimit) {
            return 'STALE';
        }

        return 'UNAVAILABLE';
    }

    /**
     * Classify the operational AIS display status for telemetry cards, tables, and API responses.
     * Mock telemetry never returns 'LIVE' so demo positions cannot masquerade as real AIS feeds.
     */
    public function classifyDisplayStatus(
        CarbonInterface|DateTimeInterface|string|null $observedAt,
        bool $isMock = false,
        bool $hasRecord = true
    ): string {
        if ($isMock) {
            return 'MOCK';
        }

        if (! $hasRecord || $observedAt === null || $observedAt === '') {
            return 'NO_COVERAGE';
        }

        $freshness = $this->classifyFreshness($observedAt);

        return $freshness === 'UNAVAILABLE' ? 'OFFLINE' : $freshness;
    }

    /**
     * Persist validated telemetry idempotently using timestamp + source deduplication.
     *
     * @param  array<string, mixed>  $telemetry
     * @return array{position: VesselPosition, created: bool}
     */
    public function persistTelemetry(Vessel $vessel, array $telemetry, ?Voyage $activeVoyage = null): array
    {
        $observedAt = $telemetry['observed_at'] instanceof CarbonInterface
            ? $telemetry['observed_at']->copy()->timezone(config('app.timezone', 'UTC'))
            : Carbon::parse((string) $telemetry['observed_at'])->timezone(config('app.timezone', 'UTC'));

        $isMock = (bool) ($telemetry['is_mock'] ?? false);
        $sourceProvider = (string) ($telemetry['source_provider'] ?? 'UNKNOWN');
        $latitude = round((float) $telemetry['latitude'], 7);
        $longitude = round((float) $telemetry['longitude'], 7);
        $feedStatus = $this->classifyDisplayStatus($observedAt, $isMock, true);
        $eventKey = is_string($telemetry['event_key'] ?? null)
            ? $telemetry['event_key']
            : ($telemetry['raw_payload']['event_key'] ?? null);

        return DB::transaction(function () use (
            $vessel,
            $telemetry,
            $activeVoyage,
            $observedAt,
            $isMock,
            $sourceProvider,
            $latitude,
            $longitude,
            $feedStatus,
            $eventKey
        ): array {
            $existing = VesselPosition::query()
                ->where('vessel_id', $vessel->id)
                ->where('source_provider', $sourceProvider)
                ->where('is_mock', $isMock)
                ->where('observed_at', $observedAt)
                ->first();

            if ($existing === null && ! $isMock) {
                $recentSame = VesselPosition::query()
                    ->where('vessel_id', $vessel->id)
                    ->where('source_provider', $sourceProvider)
                    ->where('is_mock', false)
                    ->orderByDesc('observed_at')
                    ->first();

                if ($recentSame !== null) {
                    $existingKey = $recentSame->raw_payload['event_key'] ?? null;
                    $sameEventKey = is_string($eventKey) && $eventKey !== '' && $existingKey === $eventKey;
                    $identicalSpotWithinTwoMinutes = $recentSame->observed_at !== null
                        && abs($recentSame->observed_at->diffInSeconds($observedAt, false)) <= 120
                        && abs((float) $recentSame->latitude - $latitude) < 0.00001
                        && abs((float) $recentSame->longitude - $longitude) < 0.00001;

                    if ($sameEventKey || $identicalSpotWithinTwoMinutes) {
                        $existing = $recentSame;
                    }
                }
            }

            if ($existing !== null) {
                $existing->forceFill([
                    'feed_status' => $feedStatus,
                    'fetched_at' => now(),
                ])->save();

                return ['position' => $existing, 'created' => false];
            }

            $created = VesselPosition::create([
                'vessel_id' => $vessel->id,
                'voyage_id' => $telemetry['voyage_id'] ?? $activeVoyage?->id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'speed_knots' => $telemetry['speed_knots'] ?? null,
                'course_deg' => $telemetry['course_deg'] ?? null,
                'heading_deg' => $telemetry['heading_deg'] ?? null,
                'nav_status' => $telemetry['nav_status'] ?? null,
                'source_provider' => $sourceProvider,
                'feed_status' => $feedStatus,
                'is_mock' => $isMock,
                'observed_at' => $observedAt,
                'fetched_at' => now(),
                'raw_payload' => $telemetry['raw_payload'] ?? null,
            ]);

            return ['position' => $created, 'created' => true];
        });
    }

    /**
     * Ingest a normalized real Open Waters event/feature, updating corridor cache and matched vessel records.
     *
     * @param  array<string, mixed>  $telemetry
     * @return array{valid: bool, matched_vessel: bool, created: bool, duplicate: bool}
     */
    public function ingestOpenWatersTelemetry(array $telemetry): array
    {
        $mmsi = $this->openWatersMapper->normalizeMmsi($telemetry['mmsi'] ?? null);
        $coords = $this->openWatersMapper->normalizeCoordinates(
            $telemetry['latitude'] ?? null,
            $telemetry['longitude'] ?? null
        );
        $observedAt = isset($telemetry['observed_at'])
            ? ($telemetry['observed_at'] instanceof CarbonInterface
                ? $telemetry['observed_at']->copy()
                : $this->openWatersMapper->parseObservedTimestamp($telemetry['observed_at']))
            : null;

        if ($mmsi === null || $coords === null || $observedAt === null) {
            return ['valid' => false, 'matched_vessel' => false, 'created' => false, 'duplicate' => false];
        }

        $normalized = array_merge($telemetry, [
            'mmsi' => $mmsi,
            'latitude' => $coords['latitude'],
            'longitude' => $coords['longitude'],
            'observed_at' => $observedAt,
            'source_provider' => 'OPEN_WATERS_AIS',
            'is_mock' => false,
        ]);

        $this->cacheCorridorVessel($normalized);

        $vessel = Vessel::query()->where('mmsi', $mmsi)->first();
        if ($vessel === null) {
            return ['valid' => true, 'matched_vessel' => false, 'created' => false, 'duplicate' => false];
        }

        $activeVoyage = $vessel->voyages()
            ->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])
            ->latest('scheduled_departure_at')
            ->first();

        $result = $this->persistTelemetry($vessel, $normalized, $activeVoyage);

        return [
            'valid' => true,
            'matched_vessel' => true,
            'created' => $result['created'],
            'duplicate' => ! $result['created'],
        ];
    }

    /**
     * Pull REST area snapshots for configured Indonesian corridors (kept well within anonymous tier caps).
     *
     * @param  array<int, string>|null  $onlyCorridors
     * @return array{ok: bool, corridors_queried: int, events_seen: int, vessels_persisted: int, duplicates: int, errors: array<int, string>}
     */
    public function syncIndonesianCorridorsSnapshot(?array $onlyCorridors = null): array
    {
        $boxes = (array) config('cargotrace.ais.openwaters.corridor_bboxes', []);
        $queried = 0;
        $eventsSeen = 0;
        $persisted = 0;
        $duplicates = 0;
        $errors = [];

        foreach ($boxes as $name => $bbox) {
            if ($onlyCorridors !== null && ! in_array($name, $onlyCorridors, true)) {
                continue;
            }
            if (! is_array($bbox) || count($bbox) !== 4) {
                continue;
            }

            $queried++;
            $res = $this->openWatersProvider->fetchAreaSnapshot($bbox);
            if (! $res['ok']) {
                $errors[] = "{$name}: {$res['reason']}";
                continue;
            }

            foreach ($res['vessels'] as $telemetry) {
                $eventsSeen++;
                $ingested = $this->ingestOpenWatersTelemetry($telemetry);
                if ($ingested['created']) {
                    $persisted++;
                } elseif ($ingested['duplicate']) {
                    $duplicates++;
                }
            }
        }

        return [
            'ok' => $queried > 0 && count($errors) < $queried,
            'corridors_queried' => $queried,
            'events_seen' => $eventsSeen,
            'vessels_persisted' => $persisted,
            'duplicates' => $duplicates,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $status
     */
    public function recordWorkerStatus(array $status): void
    {
        $sanitized = $status;
        if (! empty($sanitized['last_error']) && is_string($sanitized['last_error'])) {
            $sanitized['last_error'] = OpenWatersAisProvider::scrubSecrets($sanitized['last_error']);
        }

        Cache::put(self::WORKER_STATUS_CACHE_KEY, $sanitized, now()->addMinutes(10));
    }

    /**
     * Non-secret AIS subsystem overview for dashboards, operators, and diagnostics.
     *
     * @return array<string, mixed>
     */
    public function getWorkerStatusSummary(): array
    {
        $driver = $this->activeDriver();
        $hasKey = trim((string) config('cargotrace.ais.api_key', '')) !== '';
        $worker = Cache::get(self::WORKER_STATUS_CACHE_KEY, []);
        $worker = is_array($worker) ? $worker : [];

        $lastHeartbeat = isset($worker['last_heartbeat_at'])
            ? Carbon::parse((string) $worker['last_heartbeat_at'])
            : null;
        $heartbeatAlive = $lastHeartbeat !== null && $lastHeartbeat->gt(now()->subSeconds(90));
        $running = (bool) ($worker['running'] ?? false) && $heartbeatAlive;

        $corridor = $this->getCorridorSnapshot();

        return [
            'driver' => $driver,
            'is_mock_mode' => $driver === 'mock',
            'api_key_configured' => $hasKey,
            'access_tier' => $hasKey ? 'personal_token' : 'anonymous',
            'running' => $running,
            'connected' => $running && (bool) ($worker['connected'] ?? false),
            'role' => $worker['role'] ?? ($hasKey ? 'personal' : 'anonymous'),
            'started_at' => $worker['started_at'] ?? null,
            'last_heartbeat_at' => $lastHeartbeat?->format('d M Y H:i:s'),
            'last_event_at' => isset($worker['last_event_at'])
                ? Carbon::parse((string) $worker['last_event_at'])->format('d M Y H:i:s')
                : null,
            'events_received' => (int) ($worker['events_received'] ?? 0),
            'events_persisted' => (int) ($worker['events_persisted'] ?? 0),
            'events_duplicated' => (int) ($worker['events_duplicated'] ?? 0),
            'reconnect_attempts' => (int) ($worker['reconnect_attempts'] ?? 0),
            'last_error' => $worker['last_error'] ?? null,
            'corridor_cached_count' => count($corridor),
        ];
    }

    /**
     * Return cached live/recent real Indonesian corridor vessels observed from Open Waters (never mock).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCorridorSnapshot(int $limit = 30): array
    {
        $items = Cache::get(self::CORRIDOR_SNAPSHOT_CACHE_KEY, []);
        if (! is_array($items)) {
            return [];
        }

        $sorted = array_values($items);
        usort($sorted, fn (array $a, array $b) => strcmp((string) ($b['observed_utc'] ?? ''), (string) ($a['observed_utc'] ?? '')));

        return array_slice($sorted, 0, max(1, $limit));
    }

    public function activeDriver(): string
    {
        return strtolower(trim((string) config('cargotrace.ais.driver', 'mock')));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveMockStatus(Vessel $vessel, ?Voyage $activeVoyage, bool $refresh): array
    {
        $latestStored = $vessel->positions()
            ->orderByDesc('observed_at')
            ->first();

        if ($refresh || $latestStored === null) {
            $fetched = $this->mockProvider->fetchPosition($vessel, $activeVoyage);
            if ($fetched !== null) {
                $persisted = $this->persistTelemetry($vessel, $fetched, $activeVoyage);
                $latestStored = $persisted['position'];
            }
        }

        if ($latestStored === null) {
            return $this->emptyStatusPayload($vessel, 'UNAVAILABLE', 'NO_RECORDED_POSITION', 'MOCK_AIS', true);
        }

        return $this->formatStoredPosition($vessel, $latestStored, 'MOCK', 'MOCK_DEMO_PROVIDER');
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveOpenWatersStatus(Vessel $vessel, ?Voyage $activeVoyage, bool $refresh): array
    {
        $latestReal = $vessel->positions()
            ->where('is_mock', false)
            ->orderByDesc('observed_at')
            ->first();

        $outcome = null;
        if ($refresh || $latestReal === null) {
            $outcome = $this->openWatersProvider->fetchVesselOutcome($vessel, $activeVoyage);
            if (($outcome['outcome'] ?? null) === 'FOUND' && is_array($outcome['position'] ?? null)) {
                $persisted = $this->persistTelemetry($vessel, $outcome['position'], $activeVoyage);
                $latestReal = $persisted['position'];
            }
        }

        if ($latestReal !== null) {
            $status = $this->classifyDisplayStatus($latestReal->observed_at, false, true);
            $reason = $outcome['reason'] ?? 'OPENWATERS_LIVE_OR_CACHED';

            return $this->formatStoredPosition($vessel, $latestReal, $status, $reason);
        }

        $outcomeName = (string) ($outcome['outcome'] ?? 'NO_COVERAGE');
        $feedStatus = match ($outcomeName) {
            'AWAITING_API_KEY' => 'AWAITING_API_KEY',
            'UNAVAILABLE' => 'UNAVAILABLE',
            default => 'NO_COVERAGE',
        };

        return $this->emptyStatusPayload(
            vessel: $vessel,
            feedStatus: $feedStatus,
            reason: (string) ($outcome['reason'] ?? 'OPENWATERS_UNKNOWN_VESSEL'),
            sourceProvider: 'OPEN_WATERS_AIS',
            isMock: false,
            attribution: $outcome['attribution'] ?? 'Open Waters AIS (https://openwaters.io/ais/)',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveCustomExternalStatus(
        Vessel $vessel,
        ?Voyage $activeVoyage,
        string $driver,
        string $apiKey,
        bool $refresh
    ): array {
        $latestReal = $vessel->positions()
            ->where('is_mock', false)
            ->orderByDesc('observed_at')
            ->first();

        if ($apiKey === '' && $latestReal === null) {
            return $this->emptyStatusPayload(
                vessel: $vessel,
                feedStatus: 'UNAVAILABLE',
                reason: 'AWAITING_API_KEY',
                sourceProvider: null,
                isMock: false,
            );
        }

        if ($refresh || $latestReal === null) {
            $provider = $this->resolveLegacyExternalProvider($driver, $apiKey);
            $fetched = $provider?->fetchPosition($vessel, $activeVoyage);
            if ($fetched !== null) {
                $persisted = $this->persistTelemetry($vessel, $fetched, $activeVoyage);
                $latestReal = $persisted['position'];
            }
        }

        if ($latestReal === null) {
            return $this->emptyStatusPayload(
                vessel: $vessel,
                feedStatus: $apiKey === '' ? 'UNAVAILABLE' : 'NO_COVERAGE',
                reason: $apiKey === '' ? 'AWAITING_API_KEY' : 'NO_RECORDED_POSITION',
                sourceProvider: null,
                isMock: false,
            );
        }

        return $this->formatStoredPosition(
            $vessel,
            $latestReal,
            $this->classifyDisplayStatus($latestReal->observed_at, false, true),
            'LIVE_PROVIDER'
        );
    }

    private function resolveLegacyExternalProvider(string $driver, string $apiKey): ?AisProviderInterface
    {
        if ($driver === '' || $driver === 'disabled' || $apiKey === '') {
            return null;
        }

        return $this->externalProvider;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatStoredPosition(
        Vessel $vessel,
        VesselPosition $position,
        string $displayStatus,
        string $reason
    ): array {
        $isMock = (bool) $position->is_mock;
        $rawPayload = is_array($position->raw_payload) ? $position->raw_payload : [];

        return [
            'available' => true,
            'feed_status' => $displayStatus,
            'freshness_raw' => $this->classifyFreshness($position->observed_at),
            'status_reason' => $reason,
            'data_mode' => $isMock ? 'MOCK_DEMO' : 'REAL_AIS',
            'is_mock' => $isMock,
            'source_provider' => $position->source_provider,
            'upstream_source' => $rawPayload['source'] ?? null,
            'attribution' => $rawPayload['attribution'] ?? ($isMock ? null : 'Open Waters AIS (https://openwaters.io/ais/)'),
            'mmsi' => $vessel->mmsi,
            'vessel_name_ais' => $rawPayload['vessel_name'] ?? null,
            'latitude' => (float) $position->latitude,
            'longitude' => (float) $position->longitude,
            'speed_knots' => $position->speed_knots !== null ? (float) $position->speed_knots : null,
            'course_deg' => $position->course_deg !== null ? (float) $position->course_deg : null,
            'heading_deg' => $position->heading_deg !== null ? (int) $position->heading_deg : null,
            'nav_status' => $position->nav_status,
            'observed_at' => $position->observed_at?->toIso8601String(),
            'observed_at_human' => $position->observed_at?->format('d M Y H:i'),
            'fetched_at' => $position->fetched_at?->toIso8601String(),
            'fetched_at_human' => $position->fetched_at?->format('d M Y H:i'),
            'worker_status' => $this->getWorkerStatusSummary(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyStatusPayload(
        Vessel $vessel,
        string $feedStatus,
        string $reason,
        ?string $sourceProvider,
        bool $isMock,
        ?string $attribution = null
    ): array {
        return [
            'available' => false,
            'feed_status' => $feedStatus,
            'freshness_raw' => 'UNAVAILABLE',
            'status_reason' => $reason,
            'data_mode' => $isMock ? 'MOCK_DEMO' : 'REAL_AIS',
            'is_mock' => $isMock,
            'source_provider' => $sourceProvider,
            'upstream_source' => null,
            'attribution' => $attribution,
            'mmsi' => $vessel->mmsi,
            'vessel_name_ais' => null,
            'latitude' => null,
            'longitude' => null,
            'speed_knots' => null,
            'course_deg' => null,
            'heading_deg' => null,
            'nav_status' => null,
            'observed_at' => null,
            'observed_at_human' => null,
            'fetched_at' => null,
            'fetched_at_human' => null,
            'worker_status' => $this->getWorkerStatusSummary(),
        ];
    }

    /**
     * Cache recent valid non-mock Indonesian corridor observations separately from registered master vessels.
     *
     * @param  array<string, mixed>  $telemetry
     */
    private function cacheCorridorVessel(array $telemetry): void
    {
        $items = Cache::get(self::CORRIDOR_SNAPSHOT_CACHE_KEY, []);
        $items = is_array($items) ? $items : [];

        $observedAt = $telemetry['observed_at'] instanceof CarbonInterface
            ? $telemetry['observed_at']->copy()
            : Carbon::parse((string) $telemetry['observed_at']);

        $raw = is_array($telemetry['raw_payload'] ?? null) ? $telemetry['raw_payload'] : [];
        $mmsi = (string) $telemetry['mmsi'];
        $existingName = $items[$mmsi]['vessel_name'] ?? null;

        $items[$mmsi] = [
            'mmsi' => $mmsi,
            'vessel_name' => $raw['vessel_name'] ?? $existingName ?? ('MMSI ' . $mmsi),
            'imo' => $raw['imo'] ?? ($items[$mmsi]['imo'] ?? null),
            'latitude' => (float) $telemetry['latitude'],
            'longitude' => (float) $telemetry['longitude'],
            'speed_knots' => $telemetry['speed_knots'] ?? null,
            'course_deg' => $telemetry['course_deg'] ?? null,
            'heading_deg' => $telemetry['heading_deg'] ?? null,
            'nav_status' => $telemetry['nav_status'] ?? null,
            'feed_status' => $this->classifyDisplayStatus($observedAt, false, true),
            'upstream_source' => $telemetry['upstream_source'] ?? ($raw['source'] ?? null),
            'attribution' => $telemetry['attribution'] ?? ($raw['attribution'] ?? 'Open Waters AIS'),
            'observed_at' => $observedAt->format('d M Y H:i'),
            'observed_utc' => $observedAt->copy()->utc()->toIso8601String(),
            'is_mock' => false,
        ];

        // Keep storage bounded to the 80 most recently observed real corridor vessels.
        if (count($items) > 80) {
            uasort($items, fn (array $a, array $b) => strcmp((string) ($b['observed_utc'] ?? ''), (string) ($a['observed_utc'] ?? '')));
            $items = array_slice($items, 0, 80, true);
        }

        Cache::put(self::CORRIDOR_SNAPSHOT_CACHE_KEY, $items, now()->addMinutes(20));
    }
}
