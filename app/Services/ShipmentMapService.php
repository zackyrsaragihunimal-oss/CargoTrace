<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Support\Collection;

class ShipmentMapService
{
    /**
     * Bounding box peta nasional Indonesia (derajat geografis).
     */
    private const MIN_LON = 94.5;
    private const MAX_LON = 141.5;
    private const MIN_LAT = -11.5;
    private const MAX_LAT = 6.5;

    /**
     * Referensi koordinat kota/hub logistik Indonesia untuk fallback event tracking.
     *
     * @var array<string, array{lat: float, lng: float}>
     */
    private const INDONESIA_HUBS = [
        'banda aceh' => ['lat' => 5.5483, 'lng' => 95.3238],
        'aceh besar' => ['lat' => 5.5235, 'lng' => 95.4204],
        'medan' => ['lat' => 3.5952, 'lng' => 98.6722],
        'deli serdang' => ['lat' => 3.6422, 'lng' => 98.8854],
        'pekanbaru' => ['lat' => 0.5071, 'lng' => 101.4478],
        'batam' => ['lat' => 1.0456, 'lng' => 104.0305],
        'padang' => ['lat' => -0.9471, 'lng' => 100.4172],
        'palembang' => ['lat' => -2.9761, 'lng' => 104.7754],
        'bandar lampung' => ['lat' => -5.4292, 'lng' => 105.2610],
        'jakarta' => ['lat' => -6.1214, 'lng' => 106.8852],
        'tangerang' => ['lat' => -6.1702, 'lng' => 106.6403],
        'bekasi' => ['lat' => -6.2383, 'lng' => 106.9756],
        'bandung' => ['lat' => -6.9175, 'lng' => 107.6191],
        'semarang' => ['lat' => -6.9667, 'lng' => 110.4167],
        'yogyakarta' => ['lat' => -7.7956, 'lng' => 110.3695],
        'solo' => ['lat' => -7.5755, 'lng' => 110.8243],
        'surabaya' => ['lat' => -7.2116, 'lng' => 112.7351],
        'malang' => ['lat' => -7.9666, 'lng' => 112.6326],
        'denpasar' => ['lat' => -8.6705, 'lng' => 115.2126],
        'mataram' => ['lat' => -8.5833, 'lng' => 116.1167],
        'kupang' => ['lat' => -10.1772, 'lng' => 123.6070],
        'pontianak' => ['lat' => -0.0263, 'lng' => 109.3425],
        'banjarmasin' => ['lat' => -3.3186, 'lng' => 114.5944],
        'balikpapan' => ['lat' => -1.2379, 'lng' => 116.8529],
        'samarinda' => ['lat' => -0.5022, 'lng' => 117.1536],
        'makassar' => ['lat' => -5.1477, 'lng' => 119.4327],
        'palu' => ['lat' => -0.8917, 'lng' => 119.8707],
        'kendari' => ['lat' => -3.9985, 'lng' => 122.5129],
        'manado' => ['lat' => 1.4748, 'lng' => 124.8421],
        'ambon' => ['lat' => -3.6954, 'lng' => 128.1814],
        'sorong' => ['lat' => -0.8762, 'lng' => 131.2558],
        'jayapura' => ['lat' => -2.5916, 'lng' => 140.6690],

    ];

    /**
     * Memetakan koleksi shipment ke payload peta nasional Indonesia.
     *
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
     * Memetakan satu shipment beserta origin, destination, dan event tracking.
     *
     * @return array<string, mixed>
     */
    public function buildOne(Shipment $shipment): array
    {
        $shipment->loadMissing([
            'originLocation',
            'destinationLocation',
            'trackingEvents.location',
        ]);

        $originCoords = $this->resolveLocationCoordinates(
            $shipment->originLocation?->latitude,
            $shipment->originLocation?->longitude,
            $shipment->originLocation?->city,
            $shipment->originLocation?->name,
            $shipment->originLocation?->country,
            $shipment->originLocation?->country_code
        );

        $destinationCoords = $this->resolveLocationCoordinates(
            $shipment->destinationLocation?->latitude,
            $shipment->destinationLocation?->longitude,
            $shipment->destinationLocation?->city,
            $shipment->destinationLocation?->name,
            $shipment->destinationLocation?->country,
            $shipment->destinationLocation?->country_code
        );

        $progress = $this->statusProgress($shipment->current_status);

        $events = $shipment->trackingEvents
            ->sortBy('event_at')
            ->values();

        $eventPoints = [];
        foreach ($events as $event) {
            $coords = $this->resolveLocationCoordinates(
                $event->latitude ?? $event->location?->latitude,
                $event->longitude ?? $event->location?->longitude,
                $event->location_name,
                $event->location?->city,
                $event->location?->country,
                $event->location?->country_code
            );

            if ($coords === null && $event->location_name) {
                $coords = $this->matchShipmentEndpoints(
                    $event->location_name,
                    $shipment,
                    $originCoords,
                    $destinationCoords
                );
            }

            // Jangan membuat koordinat perkiraan untuk event yang tidak memiliki
            // koordinat atau lokasi yang dapat dikenali. Event tetap tampil di
            // timeline, tetapi tidak diposisikan sebagai titik tracking palsu.
            $svgPoint = $coords
                ? $this->toSvgPoint($coords['lat'], $coords['lng'])
                : null;

            $eventPoints[] = [
                'id' => $event->id,
                'event_type' => $event->event_type,
                'status' => $event->status,
                'location_name' => $event->location_name ?: ($event->location?->city ?? '-'),
                'event_at' => $event->event_at?->format('d M Y H:i') ?? '-',
                'lat' => $coords['lat'] ?? null,
                'lng' => $coords['lng'] ?? null,
                'x' => $svgPoint['x'] ?? null,
                'y' => $svgPoint['y'] ?? null,
            ];
        }

        $latestEvent = $events->last();

        $currentCoords = null;
        $currentLocationLabel = '-';

        foreach (array_reverse($eventPoints) as $eventPoint) {
            if ($eventPoint['lat'] !== null && $eventPoint['lng'] !== null) {
                $currentCoords = [
                    'lat' => $eventPoint['lat'],
                    'lng' => $eventPoint['lng'],
                ];
                $currentLocationLabel = $eventPoint['location_name'];
                break;
            }
        }

        $originSvg = $originCoords
            ? $this->toSvgPoint($originCoords['lat'], $originCoords['lng'])
            : null;
        $destinationSvg = $destinationCoords
            ? $this->toSvgPoint($destinationCoords['lat'], $destinationCoords['lng'])
            : null;
        $currentSvg = $currentCoords
            ? $this->toSvgPoint($currentCoords['lat'], $currentCoords['lng'])
            : null;

        return [
            'id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'cargo_type' => $shipment->cargo_type,
            'current_status' => $shipment->current_status,
            'progress' => $progress,
            'tracking_mode' => 'event_based',
            'url' => route('shipments.show', $shipment),
            'origin' => [
                'name' => $shipment->originLocation?->name ?? '-',
                'city' => $shipment->originLocation?->city ?? '-',
                'province' => $shipment->originLocation?->state_province ?? '',
                'lat' => $originCoords['lat'] ?? null,
                'lng' => $originCoords['lng'] ?? null,
                'x' => $originSvg['x'] ?? null,
                'y' => $originSvg['y'] ?? null,
            ],
            'destination' => [
                'name' => $shipment->destinationLocation?->name ?? '-',
                'city' => $shipment->destinationLocation?->city ?? '-',
                'province' => $shipment->destinationLocation?->state_province ?? '',
                'lat' => $destinationCoords['lat'] ?? null,
                'lng' => $destinationCoords['lng'] ?? null,
                'x' => $destinationSvg['x'] ?? null,
                'y' => $destinationSvg['y'] ?? null,
            ],
            'current' => [
                'lat' => $currentCoords['lat'] ?? null,
                'lng' => $currentCoords['lng'] ?? null,
                'x' => $currentSvg['x'] ?? null,
                'y' => $currentSvg['y'] ?? null,
                'label' => $currentLocationLabel,
                'coordinates_available' => $currentCoords !== null,
            ],
            'latest_event' => $latestEvent ? [
                'event_type' => $latestEvent->event_type,
                'status' => $latestEvent->status,
                'location_name' => $latestEvent->location_name ?? '-',
                'event_at' => $latestEvent->event_at?->format('d M Y H:i') ?? '-',
            ] : null,
            'events' => $eventPoints,
        ];
    }

    /**
     * Konversi koordinat lintang/bujur Indonesia ke kanvas SVG 1000 x 420.
     *
     * @return array{x: float, y: float}
     */
    public function toSvgPoint(float $lat, float $lng): array
    {
        $clampedLng = max(self::MIN_LON, min(self::MAX_LON, $lng));
        $clampedLat = max(self::MIN_LAT, min(self::MAX_LAT, $lat));

        $x = (($clampedLng - self::MIN_LON) / (self::MAX_LON - self::MIN_LON)) * 940 + 30;
        $y = ((self::MAX_LAT - $clampedLat) / (self::MAX_LAT - self::MIN_LAT)) * 360 + 30;

        return [
            'x' => round($x, 1),
            'y' => round($y, 1),
        ];
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function resolveLocationCoordinates(
        mixed $lat,
        mixed $lng,
        ?string $primaryName,
        ?string $secondaryName = null,
        ?string $country = null,
        ?string $countryCode = null
    ): ?array {
        if (
            ($country !== null && mb_strtolower(trim($country)) !== 'indonesia')
            || ($countryCode !== null && strtoupper(trim($countryCode)) !== 'ID')
        ) {
            return null;
        }

        if (is_numeric($lat) && is_numeric($lng)) {
            $latFloat = (float) $lat;
            $lngFloat = (float) $lng;

            $coordinates = ['lat' => $latFloat, 'lng' => $lngFloat];

            if ($this->isWithinNationalBounds($coordinates)) {
                return $coordinates;
            }
        }

        foreach ([$primaryName, $secondaryName] as $candidate) {
            if (! $candidate) {
                continue;
            }

            $normalized = mb_strtolower(trim($candidate));

            if (isset(self::INDONESIA_HUBS[$normalized])) {
                $coordinates = self::INDONESIA_HUBS[$normalized];

                if ($this->isWithinNationalBounds($coordinates)) {
                    return $coordinates;
                }
            }

            foreach (self::INDONESIA_HUBS as $hubName => $coords) {
                if (str_contains($normalized, $hubName) && $this->isWithinNationalBounds($coords)) {
                    return $coords;
                }
            }
        }

        return null;
    }

    /**
     * @param  array{lat: float, lng: float}  $originCoords
     * @param  array{lat: float, lng: float}  $destinationCoords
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
        ]);

        if (in_array($needle, $originNames, true)) {
            return $originCoords;
        }

        $destinationNames = array_filter([
            mb_strtolower(trim($shipment->destinationLocation?->city ?? '')),
            mb_strtolower(trim($shipment->destinationLocation?->name ?? '')),
        ]);

        if (in_array($needle, $destinationNames, true)) {
            return $destinationCoords;
        }

        return null;
    }

    /**
     * Pastikan titik berada dalam batas geografis tampilan peta nasional.
     *
     * @param  array{lat: float, lng: float}  $coordinates
     */
    private function isWithinNationalBounds(array $coordinates): bool
    {
        return $coordinates['lng'] >= self::MIN_LON
            && $coordinates['lng'] <= self::MAX_LON
            && $coordinates['lat'] >= self::MIN_LAT
            && $coordinates['lat'] <= self::MAX_LAT;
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
