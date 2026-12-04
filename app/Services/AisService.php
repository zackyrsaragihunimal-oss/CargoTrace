<?php

namespace App\Services;

use App\Models\Vessel;
use App\Models\VesselPosition;
use App\Models\Voyage;
use App\Services\Ais\AisProviderInterface;
use App\Services\Ais\MockAisProvider;
use App\Services\Ais\UnconfiguredAisProvider;
use Illuminate\Support\Carbon;

class AisService
{
    public function __construct(
        private MockAisProvider $mockProvider,
        private UnconfiguredAisProvider $externalProvider
    ) {
    }

    /**
     * Resolve vessel AIS position using configured driver, persist snapshot when valid,
     * and classify feed freshness as LIVE / DELAYED / STALE / UNAVAILABLE.
     *
     * @return array<string, mixed>
     */
    public function getVesselStatus(Vessel $vessel, ?Voyage $activeVoyage = null, bool $refresh = false): array
    {
        $driver = strtolower((string) config('cargotrace.ais.driver', 'mock'));
        $apiKey = trim((string) config('cargotrace.ais.api_key', ''));

        $latestStored = $vessel->positions()
            ->orderByDesc('observed_at')
            ->first();

        if ($refresh || $latestStored === null) {
            $provider = $this->resolveProvider($driver, $apiKey);
            $fetched = $provider?->fetchPosition($vessel, $activeVoyage);

            if ($fetched !== null) {
                $observedAt = Carbon::parse($fetched['observed_at']);
                $feedStatus = $this->classifyFreshness($observedAt);

                $latestStored = VesselPosition::create([
                    'vessel_id' => $vessel->id,
                    'voyage_id' => $fetched['voyage_id'] ?? $activeVoyage?->id,
                    'latitude' => $fetched['latitude'],
                    'longitude' => $fetched['longitude'],
                    'speed_knots' => $fetched['speed_knots'] ?? null,
                    'course_deg' => $fetched['course_deg'] ?? null,
                    'heading_deg' => $fetched['heading_deg'] ?? null,
                    'nav_status' => $fetched['nav_status'] ?? null,
                    'source_provider' => $fetched['source_provider'],
                    'feed_status' => $feedStatus,
                    'is_mock' => (bool) ($fetched['is_mock'] ?? true),
                    'observed_at' => $observedAt,
                    'fetched_at' => now(),
                    'raw_payload' => $fetched['raw_payload'] ?? null,
                ]);
            }
        }

        if ($latestStored === null) {
            $awaitingKey = $driver !== 'mock' && $apiKey === '';

            return [
                'available' => false,
                'feed_status' => 'UNAVAILABLE',
                'status_reason' => $awaitingKey ? 'AWAITING_API_KEY' : 'NO_POSITION_SIGNAL',
                'is_mock' => false,
                'source_provider' => $driver === 'disabled' ? 'DISABLED' : strtoupper($driver),
                'latitude' => null,
                'longitude' => null,
                'speed_knots' => null,
                'course_deg' => null,
                'heading_deg' => null,
                'nav_status' => null,
                'observed_at' => null,
                'fetched_at' => null,
            ];
        }

        $feedStatus = $this->classifyFreshness($latestStored->observed_at);

        return [
            'available' => $feedStatus !== 'UNAVAILABLE',
            'feed_status' => $feedStatus,
            'status_reason' => $latestStored->is_mock ? 'MOCK_DEMO_PROVIDER' : 'LIVE_PROVIDER',
            'is_mock' => (bool) $latestStored->is_mock,
            'source_provider' => $latestStored->source_provider,
            'latitude' => (float) $latestStored->latitude,
            'longitude' => (float) $latestStored->longitude,
            'speed_knots' => $latestStored->speed_knots !== null ? (float) $latestStored->speed_knots : null,
            'course_deg' => $latestStored->course_deg !== null ? (float) $latestStored->course_deg : null,
            'heading_deg' => $latestStored->heading_deg !== null ? (int) $latestStored->heading_deg : null,
            'nav_status' => $latestStored->nav_status,
            'observed_at' => $latestStored->observed_at?->toIso8601String(),
            'fetched_at' => $latestStored->fetched_at?->toIso8601String(),
        ];
    }

    public function classifyFreshness(?Carbon $observedAt): string
    {
        if (! $observedAt) {
            return 'UNAVAILABLE';
        }

        $ageMinutes = $observedAt->diffInMinutes(now());
        $liveLimit = (int) config('cargotrace.ais.live_threshold_minutes', 15);
        $delayedLimit = (int) config('cargotrace.ais.delayed_threshold_minutes', 180);
        $staleLimit = (int) config('cargotrace.ais.stale_threshold_minutes', 1440);

        if ($ageMinutes <= $liveLimit) {
            return 'LIVE';
        }

        if ($ageMinutes <= $delayedLimit) {
            return 'DELAYED';
        }

        if ($ageMinutes <= $staleLimit) {
            return 'STALE';
        }

        return 'UNAVAILABLE';
    }

    private function resolveProvider(string $driver, string $apiKey): ?AisProviderInterface
    {
        if ($driver === 'disabled') {
            return null;
        }

        if ($driver === 'mock') {
            return $this->mockProvider;
        }

        return $apiKey !== '' ? $this->externalProvider : null;
    }
}
