<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Support\Collection;

class ShipmentMapService
{
    private const MIN_LON = 94.5;
    private const MAX_LON = 141.5;
    private const MIN_LAT = -11.5;
    private const MAX_LAT = 6.5;

    /**
     * Explicit reference port coordinates for recognized maritime ports when events lack raw coordinates.
     * Unknown location names intentionally resolve to null (never invented).
     *
     * @var array<string, array{lat: float, lng: float}>
     */
    private const KNOWN_PORTS = [
        'banda aceh' => ['lat' => 5.5483, 'lng' => 95.3238],
        'aceh besar' => ['lat' => 5.5235, 'lng' => 95.4204],
        'medan' => ['lat' => 3.7833, 'lng' => 98.6833],
        'belawan' => ['lat' => 3.7833, 'lng' => 98.6833],
        'deli serdang' => ['lat' => 3.6422, 'lng' => 98.8854],
        'pekanbaru' => ['lat' => 0.5071, 'lng' => 101.4478],
        'batam' => ['lat' => 1.1583, 'lng' => 104.0108],
        'padang' => ['lat' => -1.0030, 'lng' => 100.3712],
        'palembang' => ['lat' => -2.9806, 'lng' => 104.7825],
        'bandar lampung' => ['lat' => -5.4689, 'lng' => 105.3170],
        'panjang' => ['lat' => -5.4689, 'lng' => 105.3170],
        'jakarta' => ['lat' => -6.1045, 'lng' => 106.8832],
        'tanjung priok' => ['lat' => -6.1045, 'lng' => 106.8832],
        'tangerang' => ['lat' => -6.1702, 'lng' => 106.6403],
        'bekasi' => ['lat' => -6.2383, 'lng' => 106.9756],
        'bandung' => ['lat' => -6.9175, 'lng' => 107.6191],
        'semarang' => ['lat' => -6.9508, 'lng' => 110.4222],
        'tanjung emas' => ['lat' => -6.9508, 'lng' => 110.4222],
        'yogyakarta' => ['lat' => -7.7956, 'lng' => 110.3695],
        'solo' => ['lat' => -7.5755, 'lng' => 110.8243],
        'surabaya' => ['lat' => -7.2036, 'lng' => 112.7327],
        'tanjung perak' => ['lat' => -7.2036, 'lng' => 112.7327],
        'denpasar' => ['lat' => -8.7429, 'lng' => 115.2121],
        'benoa' => ['lat' => -8.7429, 'lng' => 115.2121],
        'mataram' => ['lat' => -8.5833, 'lng' => 116.1167],
        'kupang' => ['lat' => -10.1945, 'lng' => 123.5450],
        'pontianak' => ['lat' => -0.0263, 'lng' => 109.3425],
        'banjarmasin' => ['lat' => -3.3282, 'lng' => 114.5681],
        'balikpapan' => ['lat' => -1.2194, 'lng' => 116.7989],
        'samarinda' => ['lat' => -0.5022, 'lng' => 117.1536],
        'makassar' => ['lat' => -5.1185, 'lng' => 119.4066],
        'palu' => ['lat' => -0.7131, 'lng' => 119.8628],
        'kendari' => ['lat' => -3.9722, 'lng' => 122.5892],
        'bitung' => ['lat' => 1.4418, 'lng' => 125.1950],
        'manado' => ['lat' => 1.4748, 'lng' => 124.8421],
        'ambon' => ['lat' => -3.6954, 'lng' => 128.1814],
        'sorong' => ['lat' => -0.8762, 'lng' => 131.2558],
        'jayapura' => ['lat' => -2.5435, 'lng' => 140.7131],
        'singapore' => ['lat' => 1.2644, 'lng' => 103.8220],
        'shanghai' => ['lat' => 31.2304, 'lng' => 121.4737],
        'tokyo' => ['lat' => 35.6528, 'lng' => 139.8395],
        'dubai' => ['lat' => 24.9857, 'lng' => 55.0273],
        'rotterdam' => ['lat' => 51.9244, 'lng' => 4.4777],
        'sydney' => ['lat' => -33.9686, 'lng' => 151.2244],
        'los angeles' => ['lat' => 33.7405, 'lng' => -118.2720],
        'port klang' => ['lat' => 3.0005, 'lng' => 101.3917],
    ];

    /**
     * @param  Collection<int, Shipment>  $shipments
     * @return array<int, array<string, mixed>>
     */
    public function buildMany(Collection $shipments): array
    {
        return $shipments
            ->map(fn (Shipment $shipment) => $this->buildOne($shipment))
            ->values()
            ->all();
    }

    /**
     * Map one maritime shipment with origin port, destination port, voyage transit calls,
     * chronological tracking event points, and verified AIS vessel position (if stored).
     *
     * @return array<string, mixed>
     */
    public function buildOne(Shipment $shipment): array
    {
        $shipment->loadMissing([
            'originLocation',
            'destinationLocation',
            'trackingEvents.location',
            'voyage.stops.port',
            'vessel.latestPosition',
            'vessel.latestRealPosition',
        ]);

        $originCoords = $this->resolveLocationCoordinates(
            $shipment->originLocation?->latitude,
            $shipment->originLocation?->longitude,
            $shipment->originLocation?->city,
            $shipment->originLocation?->name
        );

        $destinationCoords = $this->resolveLocationCoordinates(
            $shipment->destinationLocation?->latitude,
            $shipment->destinationLocation?->longitude,
            $shipment->destinationLocation?->city,
            $shipment->destinationLocation?->name
        );

        $progress = $this->statusProgress($shipment->current_status);
        $events = $shipment->trackingEvents->sortBy('event_at')->values();

        $eventPoints = [];
        foreach ($events as $event) {
            $coords = $this->resolveLocationCoordinates(
                $event->latitude ?? $event->location?->latitude,
                $event->longitude ?? $event->location?->longitude,
                $event->location_name,
                $event->location?->city
            );

            if ($coords === null && $event->location_name) {
                $coords = $this->matchShipmentEndpoints(
                    $event->location_name,
                    $shipment,
                    $originCoords,
                    $destinationCoords
                );
            }

            $svgPoint = $coords ? $this->toSvgPoint($coords['lat'], $coords['lng']) : null;

            $eventPoints[] = [
                'id' => $event->id,
                'event_type' => $event->milestone_code ?: $event->event_type,
                'status' => $event->status,
                'location_name' => $event->location_name ?: ($event->location?->city ?? '-'),
                'event_at' => $event->event_at?->format('d M Y H:i') ?? '-',
                'lat' => $coords['lat'] ?? null,
                'lng' => $coords['lng'] ?? null,
                'x' => $svgPoint['x'] ?? null,
                'y' => $svgPoint['y'] ?? null,
            ];
        }

        $transitStops = [];
        foreach ($shipment->voyage?->stops ?? [] as $stop) {
            if ($stop->stop_type !== 'TRANSIT' || ! $stop->port) {
                continue;
            }
            if (! is_numeric($stop->port->latitude) || ! is_numeric($stop->port->longitude)) {
                continue;
            }

            $transitStops[] = [
                'name' => $stop->port->name,
                'city' => $stop->port->city,
                'status' => $stop->status,
                'lat' => (float) $stop->port->latitude,
                'lng' => (float) $stop->port->longitude,
            ];
        }

        $latestEvent = $events->last();
        $currentCoords = null;
        $currentLocationLabel = '-';

        foreach (array_reverse($eventPoints) as $eventPoint) {
            if ($eventPoint['lat'] !== null && $eventPoint['lng'] !== null) {
                $currentCoords = ['lat' => $eventPoint['lat'], 'lng' => $eventPoint['lng']];
                $currentLocationLabel = $eventPoint['location_name'];
                break;
            }
        }

        $aisService = app(AisService::class);
        $latestAis = $aisService->activeDriver() === 'mock'
            ? $shipment->vessel?->latestPosition
            : $shipment->vessel?->latestRealPosition;
        $aisRawPayload = is_array($latestAis?->raw_payload) ? $latestAis->raw_payload : [];
        $aisDisplayStatus = $latestAis
            ? $aisService->classifyDisplayStatus($latestAis->observed_at, (bool) $latestAis->is_mock, true)
            : null;
        $aisPayload = $latestAis ? [
            'vessel_name' => $shipment->vessel->name,
            'imo_number' => $shipment->vessel->imo_number,
            'mmsi' => $shipment->vessel->mmsi,
            'lat' => (float) $latestAis->latitude,
            'lng' => (float) $latestAis->longitude,
            'speed_knots' => $latestAis->speed_knots !== null ? (float) $latestAis->speed_knots : null,
            'course_deg' => $latestAis->course_deg !== null ? (float) $latestAis->course_deg : null,
            'heading_deg' => $latestAis->heading_deg !== null ? (int) $latestAis->heading_deg : null,
            'nav_status' => $latestAis->nav_status,
            'feed_status' => $aisDisplayStatus,
            'is_mock' => (bool) $latestAis->is_mock,
            'source_provider' => $latestAis->source_provider,
            'upstream_source' => $aisRawPayload['source'] ?? null,
            'attribution' => $aisRawPayload['attribution'] ?? null,
            'observed_at' => $latestAis->observed_at?->format('d M Y H:i') ?? '-',
            'fetched_at' => $latestAis->fetched_at?->format('d M Y H:i') ?? '-',
        ] : null;

        $originSvg = $originCoords ? $this->toSvgPoint($originCoords['lat'], $originCoords['lng']) : null;
        $destinationSvg = $destinationCoords ? $this->toSvgPoint($destinationCoords['lat'], $destinationCoords['lng']) : null;
        $currentSvg = $currentCoords ? $this->toSvgPoint($currentCoords['lat'], $currentCoords['lng']) : null;

        return [
            'id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'cargo_type' => $shipment->cargo_type,
            'current_status' => $shipment->current_status,
            'progress' => $progress,
            'tracking_mode' => 'event_based',
            'url' => route('shipments.show', $shipment),
            'vessel_name' => $shipment->vessel?->name,
            'voyage_number' => $shipment->voyage?->voyage_number,
            'ais_position' => $aisPayload,
            'transit_stops' => $transitStops,
            'origin' => [
                'name' => $shipment->originLocation?->name ?? '-',
                'city' => $shipment->originLocation?->city ?? '-',
                'province' => $shipment->originLocation?->state_province ?? '',
                'country' => $shipment->originLocation?->country ?? '',
                'unlocode' => $shipment->originLocation?->unlocode ?? '',
                'lat' => $originCoords['lat'] ?? null,
                'lng' => $originCoords['lng'] ?? null,
                'x' => $originSvg['x'] ?? null,
                'y' => $originSvg['y'] ?? null,
            ],
            'destination' => [
                'name' => $shipment->destinationLocation?->name ?? '-',
                'city' => $shipment->destinationLocation?->city ?? '-',
                'province' => $shipment->destinationLocation?->state_province ?? '',
                'country' => $shipment->destinationLocation?->country ?? '',
                'unlocode' => $shipment->destinationLocation?->unlocode ?? '',
                'lat' => $destinationCoords['lat'] ?? null,
                'lng' => $destinationCoords['lng'] ?? null,
                'x' => $destinationSvg['x'] ?? null,
                'y' => $destinationSvg['y'] ?? null,
            ],
            'current' => [
                'location' => $currentLocationLabel,
                'coordinates_available' => $currentCoords !== null,
                'event_type' => $latestEvent?->milestone_code ?: $latestEvent?->event_type,
                'event_at' => $latestEvent?->event_at?->format('d M Y H:i') ?? '-',
                'lat' => $currentCoords['lat'] ?? null,
                'lng' => $currentCoords['lng'] ?? null,
                'x' => $currentSvg['x'] ?? null,
                'y' => $currentSvg['y'] ?? null,
            ],
            'events' => $eventPoints,
        ];
    }

    /**
     * @return array{x: float, y: float}
     */
    public function toSvgPoint(float $lat, float $lng): array
    {
        $clampedLng = max(self::MIN_LON, min(self::MAX_LON, $lng));
        $clampedLat = max(self::MIN_LAT, min(self::MAX_LAT, $lat));

        $x = (($clampedLng - self::MIN_LON) / (self::MAX_LON - self::MIN_LON)) * 940 + 30;
        $y = ((self::MAX_LAT - $clampedLat) / (self::MAX_LAT - self::MIN_LAT)) * 360 + 30;

        return ['x' => round($x, 1), 'y' => round($y, 1)];
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function resolveLocationCoordinates(
        mixed $lat,
        mixed $lng,
        ?string $primaryName,
        ?string $secondaryName = null
    ): ?array {
        if (is_numeric($lat) && is_numeric($lng)) {
            $latFloat = (float) $lat;
            $lngFloat = (float) $lng;

            if ($latFloat >= -90.0 && $latFloat <= 90.0 && $lngFloat >= -180.0 && $lngFloat <= 180.0) {
                return ['lat' => $latFloat, 'lng' => $lngFloat];
            }
        }

        foreach ([$primaryName, $secondaryName] as $candidate) {
            if (! $candidate) {
                continue;
            }

            $normalized = mb_strtolower(trim($candidate));
            if (isset(self::KNOWN_PORTS[$normalized])) {
                return self::KNOWN_PORTS[$normalized];
            }

            foreach (self::KNOWN_PORTS as $portName => $coords) {
                if (str_contains($normalized, $portName)) {
                    return $coords;
                }
            }
        }

        return null;
    }

    /**
     * @param  array{lat: float, lng: float}|null  $originCoords
     * @param  array{lat: float, lng: float}|null  $destinationCoords
     * @return array{lat: float, lng: float}|null
     */
    private function matchShipmentEndpoints(
        string $locationName,
        Shipment $shipment,
        ?array $originCoords,
        ?array $destinationCoords
    ): ?array {
        $needle = mb_strtolower(trim($locationName));

        $originNames = array_filter([
            mb_strtolower(trim($shipment->originLocation?->city ?? '')),
            mb_strtolower(trim($shipment->originLocation?->name ?? '')),
            mb_strtolower(trim($shipment->originLocation?->unlocode ?? '')),
        ]);

        if (in_array($needle, $originNames, true)) {
            return $originCoords;
        }

        $destinationNames = array_filter([
            mb_strtolower(trim($shipment->destinationLocation?->city ?? '')),
            mb_strtolower(trim($shipment->destinationLocation?->name ?? '')),
            mb_strtolower(trim($shipment->destinationLocation?->unlocode ?? '')),
        ]);

        if (in_array($needle, $destinationNames, true)) {
            return $destinationCoords;
        }

        return null;
    }

    private function statusProgress(string $status): int
    {
        return match ($status) {
            'CREATED' => 12,
            'BOOKED' => 25,
            'PICKED_UP' => 42,
            'IN_TRANSIT' => 66,
            'ARRIVED' => 88,
            'DELIVERED' => 100,
            'CANCELLED' => 0,
            default => 15,
        };
    }
}
