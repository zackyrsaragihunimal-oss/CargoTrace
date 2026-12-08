<?php

namespace App\Console\Commands;

use App\Models\Vessel;
use App\Services\Ais\OpenWatersAisProvider;
use App\Services\Ais\OpenWatersPayloadMapper;
use App\Services\Ais\OpenWatersWebSocketClient;
use App\Services\AisService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class RunOpenWatersAisWorker extends Command
{
    protected $signature = 'ais:stream-worker
        {--mmsi=* : Specific 9-digit MMSI numbers to subscribe to}
        {--bbox=* : Bounding box filter formatted as minLat,minLon,maxLat,maxLon}
        {--duration=0 : Run for N seconds before exiting cleanly (0 = daemon loop)}
        {--max-messages=0 : Stop after receiving N WebSocket messages (0 = unlimited)}
        {--snapshot-only : Sync Indonesian corridors once over Open Waters REST without opening a WebSocket stream}
        {--rest-snapshot : Run an initial REST corridor snapshot before starting the WebSocket stream}
        {--no-snapshot : Set snapshot=false in the Open Waters WebSocket subscribe payload}';

    protected $description = 'Stream real-time AIS vessel telemetry from Open Waters AIS WebSocket/REST into CargoTrace.';

    private bool $shouldStop = false;

    public function handle(
        AisService $aisService,
        OpenWatersPayloadMapper $mapper,
        OpenWatersWebSocketClient $wsClient
    ): int {
        if ($this->option('snapshot-only')) {
            return $this->runRestSnapshotOnly($aisService);
        }

        $lock = Cache::lock(AisService::WORKER_LOCK_KEY, 120);
        if (! $lock->get()) {
            $this->warn('Another Open Waters AIS worker instance is already active.');

            return self::FAILURE;
        }

        $this->registerSignalHandlers();

        $wsUrl = (string) config('cargotrace.ais.openwaters.ws_url', 'wss://ais.openwaters.io/v1/stream');
        $userAgent = (string) config(
            'cargotrace.ais.openwaters.user_agent',
            'CargoTrace-Maritime/1.0 (+https://github.com/zackyrsaragihunimal-oss/CargoTrace)'
        );
        $apiKey = trim((string) config('cargotrace.ais.api_key', ''));
        $duration = max(0, (int) $this->option('duration'));
        $maxMessages = max(0, (int) $this->option('max-messages'));
        $pingInterval = max(10, (int) config('cargotrace.ais.openwaters.ping_interval_seconds', 30));
        $initialBackoff = max(1, (int) config('cargotrace.ais.openwaters.reconnect_initial_seconds', 3));
        $maxBackoff = max($initialBackoff, (int) config('cargotrace.ais.openwaters.reconnect_max_seconds', 120));

        $startedAt = now();
        $deadline = $duration > 0 ? microtime(true) + $duration : null;

        $stats = [
            'running' => true,
            'connected' => false,
            'role' => $apiKey !== '' ? 'personal' : 'anonymous',
            'limits' => null,
            'started_at' => $startedAt->toIso8601String(),
            'last_heartbeat_at' => now()->toIso8601String(),
            'last_event_at' => null,
            'events_received' => 0,
            'events_persisted' => 0,
            'events_duplicated' => 0,
            'reconnect_attempts' => 0,
            'last_error' => null,
        ];

        $aisService->recordWorkerStatus($stats);

        if ($this->option('rest-snapshot')) {
            $snapshotSummary = $aisService->syncIndonesianCorridorsSnapshot();
            $this->info(sprintf(
                'Initial REST corridor sync: %d corridors, %d vessels seen, %d persisted.',
                $snapshotSummary['corridors_queried'],
                $snapshotSummary['events_seen'],
                $snapshotSummary['vessels_persisted']
            ));
        }

        $backoffSeconds = $initialBackoff;
        $totalMessagesProcessed = 0;

        try {
            while (! $this->shouldStop && ($deadline === null || microtime(true) < $deadline)) {
                try {
                    $this->info("Connecting to Open Waters AIS stream ({$wsUrl})...");
                    $wsClient->connect($wsUrl, $userAgent, $apiKey !== '' ? $apiKey : null, 10);
                    $wsClient->setReadTimeout(2);

                    $stats['connected'] = true;
                    $stats['last_error'] = null;
                    $stats['last_heartbeat_at'] = now()->toIso8601String();
                    $aisService->recordWorkerStatus($stats);

                    $subscribed = false;
                    $lastPingAt = microtime(true);
                    $lastHeartbeatFlush = microtime(true);

                    while (! $this->shouldStop && ($deadline === null || microtime(true) < $deadline)) {
                        if ($maxMessages > 0 && $totalMessagesProcessed >= $maxMessages) {
                            $this->shouldStop = true;
                            break;
                        }

                        if (! $subscribed) {
                            // Wait briefly for server welcome frame first so limits govern our caps;
                            // subscribe immediately if none arrives on first read.
                            $incoming = $wsClient->receiveNext();
                            if ($incoming === null) {
                                $this->sendSubscription($wsClient, $mapper, []);
                                $subscribed = true;
                                continue;
                            }
                        } else {
                            if ((microtime(true) - $lastPingAt) >= $pingInterval) {
                                $wsClient->sendPing('cargotrace');
                                $lastPingAt = microtime(true);
                            }
                            $incoming = $wsClient->receiveNext();
                        }

                        if ((microtime(true) - $lastHeartbeatFlush) >= 3.0) {
                            $lock->forceRelease();
                            $lock = Cache::lock(AisService::WORKER_LOCK_KEY, 120);
                            $lock->get();
                            $stats['last_heartbeat_at'] = now()->toIso8601String();
                            $aisService->recordWorkerStatus($stats);
                            $lastHeartbeatFlush = microtime(true);
                        }

                        if ($incoming === null) {
                            continue;
                        }

                        $kind = $incoming['kind'] ?? '';
                        if ($kind === 'eof' || $kind === 'close') {
                            throw new \RuntimeException('Stream closed by Open Waters server.');
                        }

                        if ($kind !== 'json' || ! is_array($incoming['message'] ?? null)) {
                            continue;
                        }

                        $totalMessagesProcessed++;
                        $msg = $incoming['message'];
                        $msgType = (string) ($msg['type'] ?? '');

                        if ($msgType === 'welcome') {
                            $limits = is_array($msg['limits'] ?? null) ? $msg['limits'] : [];
                            $stats['role'] = (string) ($msg['role'] ?? $stats['role']);
                            $stats['limits'] = $limits;
                            $backoffSeconds = $initialBackoff;

                            if (! $subscribed) {
                                $this->sendSubscription($wsClient, $mapper, $limits);
                                $subscribed = true;
                            }
                            $aisService->recordWorkerStatus($stats);
                            continue;
                        }

                        if ($msgType === 'ack') {
                            $this->info('Open Waters subscription acknowledged.');
                            continue;
                        }

                        if ($msgType === 'error') {
                            $errText = OpenWatersAisProvider::scrubSecrets((string) ($msg['error'] ?? 'Unknown stream error'));
                            $stats['last_error'] = $errText;
                            $aisService->recordWorkerStatus($stats);
                            $this->warn("Open Waters stream error: {$errText}");
                            continue;
                        }

                        if ($msgType === 'event') {
                            $stats['events_received']++;
                            $mapped = $mapper->mapWebSocketEvent($msg);
                            if ($mapped === null) {
                                continue;
                            }

                            $stats['last_event_at'] = now()->toIso8601String();
                            $ingested = $aisService->ingestOpenWatersTelemetry($mapped);
                            if ($ingested['created']) {
                                $stats['events_persisted']++;
                            } elseif ($ingested['duplicate']) {
                                $stats['events_duplicated']++;
                            }
                            $backoffSeconds = $initialBackoff;
                        }
                    }
                } catch (Throwable $exception) {
                    $wsClient->close();
                    $safeError = OpenWatersAisProvider::scrubSecrets($exception->getMessage());
                    $stats['connected'] = false;
                    $stats['reconnect_attempts']++;
                    $stats['last_error'] = $safeError;
                    $stats['last_heartbeat_at'] = now()->toIso8601String();
                    $aisService->recordWorkerStatus($stats);

                    Log::warning('Open Waters AIS WebSocket worker reconnecting', [
                        'attempt' => $stats['reconnect_attempts'],
                        'error' => $safeError,
                    ]);

                    if ($this->shouldStop || ($deadline !== null && microtime(true) >= $deadline)) {
                        break;
                    }

                    $sleepFor = $backoffSeconds;
                    if ($deadline !== null) {
                        $remaining = max(0, (int) floor($deadline - microtime(true)));
                        $sleepFor = min($sleepFor, $remaining);
                    }

                    if ($sleepFor > 0) {
                        $this->warn("Reconnecting in {$sleepFor}s ({$safeError})...");
                        sleep($sleepFor);
                    }

                    $backoffSeconds = min($maxBackoff, $backoffSeconds * 2);
                }
            }
        } finally {
            $wsClient->close();
            $stats['running'] = false;
            $stats['connected'] = false;
            $stats['last_heartbeat_at'] = now()->toIso8601String();
            $aisService->recordWorkerStatus($stats);
            $lock->forceRelease();
        }

        $this->info(sprintf(
            'Open Waters worker stopped cleanly. Received=%d Persisted=%d Duplicated=%d.',
            $stats['events_received'],
            $stats['events_persisted'],
            $stats['events_duplicated']
        ));

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $limits
     */
    private function sendSubscription(
        OpenWatersWebSocketClient $wsClient,
        OpenWatersPayloadMapper $mapper,
        array $limits
    ): void {
        $hasKey = trim((string) config('cargotrace.ais.api_key', '')) !== '';
        $maxArea = (float) ($limits['area'] ?? ($hasKey ? 400.0 : 100.0));
        $maxMmsis = (int) ($limits['mmsis'] ?? ($hasKey ? 50 : 10));

        $boxes = $this->resolveSubscriptionBoxes($mapper, $maxArea);
        $mmsis = $this->resolveSubscriptionMmsis($mapper, $maxMmsis);

        $payload = [
            'type' => 'subscribe',
            'snapshot' => ! $this->option('no-snapshot'),
        ];

        if (! empty($boxes)) {
            $payload['bbox'] = $boxes;
        }
        if (! empty($mmsis)) {
            $payload['mmsi'] = array_map('intval', $mmsis);
        }

        $wsClient->sendJson($payload);
    }

    /**
     * @return array<int, array<int, float>>
     */
    private function resolveSubscriptionBoxes(OpenWatersPayloadMapper $mapper, float $maxArea): array
    {
        $rawBoxes = (array) $this->option('bbox');
        $parsed = [];

        if (! empty($rawBoxes)) {
            foreach ($rawBoxes as $boxStr) {
                $parts = array_map('trim', explode(',', (string) $boxStr));
                if (count($parts) === 4 && count(array_filter($parts, 'is_numeric')) === 4) {
                    $parsed[] = array_map('floatval', $parts);
                }
            }
        } else {
            foreach ((array) config('cargotrace.ais.openwaters.corridor_bboxes', []) as $box) {
                if (is_array($box) && count($box) === 4) {
                    $parsed[] = $box;
                }
            }
        }

        return $mapper->clampBoundingBoxesToAreaLimit($parsed, $maxArea);
    }

    /**
     * @return array<int, string>
     */
    private function resolveSubscriptionMmsis(OpenWatersPayloadMapper $mapper, int $maxMmsis): array
    {
        $explicit = array_filter((array) $this->option('mmsi'));
        $candidates = ! empty($explicit)
            ? $explicit
            : Vessel::query()
                ->where('is_active', true)
                ->whereNotNull('mmsi')
                ->pluck('mmsi')
                ->all();

        $normalized = [];
        foreach ($candidates as $candidate) {
            $mmsi = $mapper->normalizeMmsi($candidate);
            if ($mmsi !== null) {
                $normalized[$mmsi] = $mmsi;
            }
        }

        return array_slice(array_values($normalized), 0, max(1, $maxMmsis));
    }

    private function runRestSnapshotOnly(AisService $aisService): int
    {
        $summary = $aisService->syncIndonesianCorridorsSnapshot();
        $this->info(sprintf(
            'Open Waters REST sync completed: queried=%d seen=%d persisted=%d duplicates=%d',
            $summary['corridors_queried'],
            $summary['events_seen'],
            $summary['vessels_persisted'],
            $summary['duplicates']
        ));

        return $summary['ok'] ? self::SUCCESS : self::FAILURE;
    }

    private function registerSignalHandlers(): void
    {
        if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGINT, function (): void {
                $this->shouldStop = true;
            });
            pcntl_signal(SIGTERM, function (): void {
                $this->shouldStop = true;
            });
        }
    }
}
