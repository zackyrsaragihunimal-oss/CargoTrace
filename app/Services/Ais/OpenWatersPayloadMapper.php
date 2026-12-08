<?php

namespace App\Services\Ais;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Throwable;

class OpenWatersPayloadMapper
{
    private const SOURCE_ATTRIBUTION_DEFAULTS = [
        'aishub' => 'Open Waters AIS (openwaters.io) · AISHub',
        'aisstream' => 'Open Waters AIS (openwaters.io) · aisstream.io',
        'barentswatch' => 'Open Waters AIS (openwaters.io) · BarentsWatch (NLOD 2.0)',
        'digitraffic' => 'Open Waters AIS (openwaters.io) · Digitraffic (CC BY 4.0)',
        'kystverket' => 'Open Waters AIS (openwaters.io) · Kystverket (NLOD 2.0)',
        'udp' => 'Open Waters AIS (openwaters.io) · Community Receiver (ODbL 1.0)',
        'station' => 'Open Waters AIS (openwaters.io) · Community Station (ODbL 1.0)',
    ];

    private const NAV_STATUS_LABELS = [
        0 => 'Underway Using Engine',
        1 => 'At Anchor',
        2 => 'Not Under Command',
        3 => 'Restricted Manoeuvrability',
        4 => 'Constrained by Draught',
        5 => 'Moored',
        6 => 'Aground',
        7 => 'Engaged in Fishing',
        8 => 'Underway Sailing',
        9 => 'Reserved (HSC)',
        10 => 'Reserved (WIG)',
        11 => 'Towing Astern',
        12 => 'Pushing Ahead / Towing Alongside',
        13 => 'Reserved',
        14 => 'AIS-SART Active',
        15 => null,
    ];

    public function isValidMmsi(mixed $mmsi): bool
    {
        $normalized = $this->normalizeMmsi($mmsi);

        return $normalized !== null;
    }

    public function normalizeMmsi(mixed $mmsi): ?string
    {
        if (is_int($mmsi)) {
            $candidate = (string) $mmsi;
        } elseif (is_string($mmsi)) {
            $candidate = trim($mmsi);
        } else {
            return null;
        }

        return preg_match('/^[1-9]\d{8}$/', $candidate) === 1 ? $candidate : null;
    }

    /**
     * Validate geographic coordinates and reject the AIS (0,0) sentinel.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function normalizeCoordinates(mixed $lat, mixed $lon): ?array
    {
        if (! is_numeric($lat) || ! is_numeric($lon)) {
            return null;
        }

        $latitude = (float) $lat;
        $longitude = (float) $lon;

        if (! is_finite($latitude) || ! is_finite($longitude)) {
            return null;
        }

        if ($latitude < -90.0 || $latitude > 90.0 || $longitude < -180.0 || $longitude > 180.0) {
            return null;
        }

        // ITU AIS encodes "position unavailable" as exact (0, 0) / (91, 181).
        if (abs($latitude) < 0.000001 && abs($longitude) < 0.000001) {
            return null;
        }

        return [
            'latitude' => round($latitude, 7),
            'longitude' => round($longitude, 7),
        ];
    }

    /**
     * Sanitize Speed over Ground (SOG): AIS sentinel >= 102.3 means unavailable.
     */
    public function normalizeSpeed(mixed $sog): ?float
    {
        if (! is_numeric($sog)) {
            return null;
        }

        $value = (float) $sog;

        if (! is_finite($value) || $value < 0.0 || $value >= 102.3) {
            return null;
        }

        return round($value, 2);
    }

    /**
     * Sanitize Course over Ground (COG): AIS sentinel >= 360.0 means unavailable.
     */
    public function normalizeCourse(mixed $cog): ?float
    {
        if (! is_numeric($cog)) {
            return null;
        }

        $value = (float) $cog;

        if (! is_finite($value) || $value < 0.0 || $value >= 360.0) {
            return null;
        }

        return round($value, 2);
    }

    /**
     * Sanitize TrueHeading: AIS sentinel 511 (or outside 0..359) means unavailable.
     */
    public function normalizeHeading(mixed $heading): ?int
    {
        if (! is_numeric($heading)) {
            return null;
        }

        $value = (int) round((float) $heading);

        if ($value === 511 || $value < 0 || $value > 359) {
            return null;
        }

        return $value;
    }

    public function mapNavigationalStatus(mixed $status): ?string
    {
        if ($status === null || $status === '') {
            return null;
        }

        if (is_int($status) || (is_string($status) && is_numeric($status) && ctype_digit(trim($status)))) {
            $code = (int) $status;

            return self::NAV_STATUS_LABELS[$code] ?? null;
        }

        if (is_string($status)) {
            $cleaned = trim($status);

            return $cleaned !== '' ? substr($cleaned, 0, 60) : null;
        }

        return null;
    }

    public function parseObservedTimestamp(mixed $timestamp): ?Carbon
    {
        if (! is_string($timestamp) && ! is_int($timestamp)) {
            return null;
        }

        $raw = trim((string) $timestamp);
        if ($raw === '') {
            return null;
        }

        try {
            $parsed = CarbonImmutable::parse($raw)->utc();
        } catch (Throwable) {
            return null;
        }

        // Reject absurd timestamps from corrupted shipboard GPS receivers (>5m in the future or pre-2000).
        if ($parsed->year < 2000 || $parsed->gt(CarbonImmutable::now('UTC')->addMinutes(5))) {
            return null;
        }

        return Carbon::instance($parsed)->timezone(config('app.timezone', 'UTC'));
    }

    /**
     * Build a normalized attribution summary from an Open Waters response.
     */
    public function resolveAttribution(mixed $attributionBlock, ?string $source): string
    {
        $sourceKey = $this->extractSourcePrefix($source);

        if (is_string($attributionBlock) && trim($attributionBlock) !== '') {
            return trim($attributionBlock);
        }

        if (is_array($attributionBlock)) {
            if ($sourceKey !== '' && isset($attributionBlock[$sourceKey]) && is_string($attributionBlock[$sourceKey])) {
                return trim($attributionBlock[$sourceKey]);
            }

            foreach ($attributionBlock as $credit) {
                if (is_string($credit) && trim($credit) !== '') {
                    return trim($credit);
                }
            }
        }

        if ($sourceKey !== '' && isset(self::SOURCE_ATTRIBUTION_DEFAULTS[$sourceKey])) {
            return self::SOURCE_ATTRIBUTION_DEFAULTS[$sourceKey];
        }

        return 'Open Waters AIS (https://openwaters.io/ais/)';
    }

    /**
     * Map an Open Waters REST GeoJSON Feature (single vessel or feature collection item).
     *
     * @param  array<string, mixed>  $feature
     * @return array<string, mixed>|null
     */
    public function mapRestFeature(array $feature, ?array $collectionAttribution = null): ?array
    {
        if (($feature['type'] ?? null) !== 'Feature') {
            return null;
        }

        $props = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
        $mmsi = $this->normalizeMmsi($props['mmsi'] ?? $feature['id'] ?? null);
        if ($mmsi === null) {
            return null;
        }

        $geometryCoords = $feature['geometry']['coordinates'] ?? null;
        if (! is_array($geometryCoords) || count($geometryCoords) < 2) {
            return null;
        }

        // GeoJSON coordinates order is always [longitude, latitude].
        $coords = $this->normalizeCoordinates($geometryCoords[1] ?? null, $geometryCoords[0] ?? null);
        if ($coords === null) {
            return null;
        }

        $observedAt = $this->parseObservedTimestamp($props['seen'] ?? null);
        if ($observedAt === null) {
            return null;
        }

        $source = is_string($props['source'] ?? null) ? trim($props['source']) : null;
        $attribution = $this->resolveAttribution($feature['attribution'] ?? $collectionAttribution, $source);
        $seenIso = $observedAt->copy()->utc()->toIso8601String();
        $eventKey = hash('sha256', "rest|{$mmsi}|{$seenIso}");

        return $this->assembleNormalizedTelemetry([
            'event_key' => $eventKey,
            'mmsi' => $mmsi,
            'latitude' => $coords['latitude'],
            'longitude' => $coords['longitude'],
            'speed_knots' => $this->normalizeSpeed($props['sog'] ?? null),
            'course_deg' => $this->normalizeCourse($props['cog'] ?? null),
            'heading_deg' => $this->normalizeHeading($props['heading'] ?? null),
            'nav_status' => $this->mapNavigationalStatus($props['nav_status'] ?? null),
            'observed_at' => $observedAt,
            'source' => $source,
            'station' => is_string($props['station'] ?? null) ? trim($props['station']) : null,
            'attribution' => $attribution,
            'license' => null,
            'msg_type' => is_string($props['msg_type'] ?? null) ? $props['msg_type'] : null,
            'vessel_name' => $this->cleanString($props['name'] ?? null, 120),
            'imo' => isset($props['imo']) && is_numeric($props['imo']) ? (string) $props['imo'] : null,
            'callsign' => $this->cleanString($props['callsign'] ?? null, 30),
            'flag' => $this->cleanString($props['flag'] ?? null, 8),
            'destination' => $this->cleanString($props['destination'] ?? null, 80),
            'near' => $this->cleanString($props['near'] ?? null, 120),
            'ship_type' => isset($props['type']) && is_numeric($props['type']) ? (int) $props['type'] : null,
            'synthesized' => false,
            'stream_mode' => 'rest',
        ]);
    }

    /**
     * Map an Open Waters WebSocket JSON "event" frame into normalized telemetry.
     *
     * @param  array<string, mixed>  $frame
     * @return array<string, mixed>|null
     */
    public function mapWebSocketEvent(array $frame): ?array
    {
        if (($frame['type'] ?? null) !== 'event') {
            return null;
        }

        $msg = is_array($frame['message'] ?? null) ? $frame['message'] : [];
        if (array_key_exists('Valid', $msg) && $msg['Valid'] === false) {
            return null;
        }

        $mmsi = $this->normalizeMmsi($frame['mmsi'] ?? $msg['UserID'] ?? null);
        if ($mmsi === null) {
            return null;
        }

        $rawLat = $frame['lat'] ?? $msg['Latitude'] ?? null;
        $rawLon = $frame['lon'] ?? $msg['Longitude'] ?? null;
        $coords = $this->normalizeCoordinates($rawLat, $rawLon);
        if ($coords === null) {
            return null;
        }

        $observedAt = $this->parseObservedTimestamp($frame['time'] ?? null);
        if ($observedAt === null) {
            return null;
        }

        $source = is_string($frame['source'] ?? null) ? trim($frame['source']) : null;
        $attribution = $this->resolveAttribution($frame['attribution'] ?? null, $source);
        $rawId = is_string($frame['id'] ?? null) ? trim($frame['id']) : '';
        $timeRaw = is_string($frame['time'] ?? null) ? trim($frame['time']) : $observedAt->copy()->utc()->toIso8601String();
        // Per Open Waters docs, event IDs are deduplicated as (id, time), never id alone.
        $eventKey = hash('sha256', "ws|{$mmsi}|{$rawId}|{$timeRaw}");

        return $this->assembleNormalizedTelemetry([
            'event_key' => $eventKey,
            'event_id' => $rawId !== '' ? $rawId : null,
            'mmsi' => $mmsi,
            'latitude' => $coords['latitude'],
            'longitude' => $coords['longitude'],
            'speed_knots' => $this->normalizeSpeed($msg['Sog'] ?? null),
            'course_deg' => $this->normalizeCourse($msg['Cog'] ?? null),
            'heading_deg' => $this->normalizeHeading($msg['TrueHeading'] ?? null),
            'nav_status' => $this->mapNavigationalStatus($msg['NavigationalStatus'] ?? null),
            'observed_at' => $observedAt,
            'source' => $source,
            'station' => is_string($frame['station'] ?? null) ? trim($frame['station']) : null,
            'attribution' => $attribution,
            'license' => $this->cleanString($frame['license'] ?? null, 40),
            'msg_type' => $this->cleanString($frame['msg_type'] ?? null, 50),
            'vessel_name' => $this->cleanString($msg['Name'] ?? null, 120),
            'imo' => isset($msg['ImoNumber']) && is_numeric($msg['ImoNumber']) && (int) $msg['ImoNumber'] > 0 ? (string) ((int) $msg['ImoNumber']) : null,
            'callsign' => $this->cleanString($msg['CallSign'] ?? null, 30),
            'flag' => null,
            'destination' => $this->cleanString($msg['Destination'] ?? null, 80),
            'near' => null,
            'ship_type' => isset($msg['Type']) && is_numeric($msg['Type']) ? (int) $msg['Type'] : null,
            'synthesized' => (bool) ($frame['synthesized'] ?? false),
            'stream_mode' => 'websocket',
        ]);
    }

    /**
     * Calculate approximate area in square degrees for [minLat, minLon, maxLat, maxLon].
     *
     * @param  array{0: float|int, 1: float|int, 2: float|int, 3: float|int}  $bbox
     */
    public function bboxAreaSqDeg(array $bbox): float
    {
        if (count($bbox) !== 4) {
            return 0.0;
        }

        $latSpan = max(0.0, (float) $bbox[2] - (float) $bbox[0]);
        $lonSpan = max(0.0, (float) $bbox[3] - (float) $bbox[1]);

        return $latSpan * $lonSpan;
    }

    /**
     * Filter bounding boxes so cumulative subscribed area never exceeds provider cap.
     *
     * @param  array<int, array<int, float|int>>  $boxes
     * @return array<int, array<int, float>>
     */
    public function clampBoundingBoxesToAreaLimit(array $boxes, float $maxAreaSqDeg = 100.0): array
    {
        $accepted = [];
        $usedArea = 0.0;

        foreach ($boxes as $box) {
            if (! is_array($box) || count($box) !== 4) {
                continue;
            }

            $normalized = [
                (float) $box[0],
                (float) $box[1],
                (float) $box[2],
                (float) $box[3],
            ];
            $area = $this->bboxAreaSqDeg($normalized);

            if ($area <= 0.0 || ($usedArea + $area) > $maxAreaSqDeg) {
                continue;
            }

            $accepted[] = $normalized;
            $usedArea += $area;
        }

        return $accepted;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function assembleNormalizedTelemetry(array $data): array
    {
        return [
            'mmsi' => $data['mmsi'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'speed_knots' => $data['speed_knots'],
            'course_deg' => $data['course_deg'],
            'heading_deg' => $data['heading_deg'],
            'nav_status' => $data['nav_status'],
            'source_provider' => 'OPEN_WATERS_AIS',
            'upstream_source' => $data['source'],
            'attribution' => $data['attribution'],
            'is_mock' => false,
            'observed_at' => $data['observed_at'],
            'event_key' => $data['event_key'],
            'raw_payload' => [
                'provider' => 'openwaters',
                'stream_mode' => $data['stream_mode'],
                'event_key' => $data['event_key'],
                'event_id' => $data['event_id'] ?? null,
                'mmsi' => $data['mmsi'],
                'msg_type' => $data['msg_type'],
                'source' => $data['source'],
                'station' => $data['station'],
                'attribution' => $data['attribution'],
                'license' => $data['license'],
                'vessel_name' => $data['vessel_name'],
                'imo' => $data['imo'],
                'callsign' => $data['callsign'],
                'flag' => $data['flag'],
                'destination' => $data['destination'],
                'near' => $data['near'],
                'ship_type' => $data['ship_type'],
                'synthesized' => $data['synthesized'],
                'observed_utc' => $data['observed_at']->copy()->utc()->toIso8601String(),
            ],
        ];
    }

    private function extractSourcePrefix(?string $source): string
    {
        if ($source === null || trim($source) === '') {
            return '';
        }

        $lower = strtolower(trim($source));

        if (str_contains($lower, ':')) {
            return explode(':', $lower, 2)[0];
        }

        return $lower;
    }

    private function cleanString(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        return $trimmed !== '' ? mb_substr($trimmed, 0, $maxLength) : null;
    }
}
