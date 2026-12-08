<?php

namespace Tests\Unit;

use App\Services\Ais\OpenWatersPayloadMapper;
use App\Services\Ais\OpenWatersWebSocketClient;
use Tests\TestCase;

class OpenWatersPayloadMapperTest extends TestCase
{
    public function test_maps_openwaters_geojson_rest_feature_accurately(): void
    {
        $mapper = new OpenWatersPayloadMapper();
        $seenIso = now()->subMinutes(4)->utc()->toIso8601String();

        $feature = [
            'type' => 'Feature',
            'id' => 525022306,
            'attribution' => [
                'station' => 'Open Waters AIS (https://openwaters.io/ais/)',
            ],
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [112.7089533, -7.1886717],
            ],
            'properties' => [
                'mmsi' => 525022306,
                'name' => 'MV.FLORES MANDIRI',
                'imo' => 9123456,
                'callsign' => 'YDA1234',
                'sog' => 11.4,
                'cog' => 88.9,
                'heading' => 91,
                'nav_status' => 0,
                'seen' => $seenIso,
                'source' => 'station:ed25519:YXtrPk2LyFxr',
                'station' => 'station:ed25519:YXtrPk2LyFxr',
                'msg_type' => 'PositionReport',
            ],
        ];

        $mapped = $mapper->mapRestFeature($feature);

        $this->assertNotNull($mapped);
        $this->assertSame('525022306', $mapped['mmsi']);
        $this->assertEqualsWithDelta(-7.1886717, $mapped['latitude'], 0.00001);
        $this->assertEqualsWithDelta(112.7089533, $mapped['longitude'], 0.00001);
        $this->assertSame(11.4, $mapped['speed_knots']);
        $this->assertSame(88.9, $mapped['course_deg']);
        $this->assertSame(91, $mapped['heading_deg']);
        $this->assertSame('Underway Using Engine', $mapped['nav_status']);
        $this->assertSame('OPEN_WATERS_AIS', $mapped['source_provider']);
        $this->assertFalse($mapped['is_mock']);
        $this->assertStringContainsString('Open Waters AIS', $mapped['attribution']);
    }

    public function test_maps_openwaters_websocket_event_and_handles_ais_sentinels(): void
    {
        $mapper = new OpenWatersPayloadMapper();
        $timeIso = now()->subMinutes(2)->utc()->toIso8601String();

        $frame = [
            'type' => 'event',
            'id' => '7e75ef57a5812f363c70bf80bfac935d',
            'time' => $timeIso,
            'source' => 'udp:9a649efef481',
            'attribution' => 'Open Waters AIS (https://openwaters.io/ais/)',
            'station' => 'udp:9a649efef481',
            'mmsi' => 525200938,
            'msg_type' => 'PositionReport',
            'lat' => 1.288035,
            'lon' => 103.9384783,
            'message' => [
                'MessageID' => 1,
                'UserID' => 525200938,
                'Valid' => true,
                'NavigationalStatus' => 5,
                'Sog' => 102.3,       // AIS N/A sentinel
                'Cog' => 360.0,       // AIS N/A sentinel
                'TrueHeading' => 511, // AIS N/A sentinel
            ],
            'synthesized' => false,
        ];

        $mapped = $mapper->mapWebSocketEvent($frame);

        $this->assertNotNull($mapped);
        $this->assertSame('525200938', $mapped['mmsi']);
        $this->assertSame('Moored', $mapped['nav_status']);
        $this->assertNull($mapped['speed_knots']);
        $this->assertNull($mapped['course_deg']);
        $this->assertNull($mapped['heading_deg']);
        $this->assertFalse($mapped['is_mock']);
    }

    public function test_rejects_invalid_coordinates_zero_zero_invalid_mmsi_and_corrupt_timestamps(): void
    {
        $mapper = new OpenWatersPayloadMapper();
        $validTime = now()->subMinute()->utc()->toIso8601String();

        // (0, 0) coordinate sentinel must be rejected
        $this->assertNull($mapper->normalizeCoordinates(0.0, 0.0));
        // Out of range coordinates must be rejected
        $this->assertNull($mapper->normalizeCoordinates(91.0, 106.8));
        $this->assertNull($mapper->normalizeCoordinates(-6.1, 181.5));

        // Invalid MMSI formats rejected
        $this->assertNull($mapper->normalizeMmsi('000000000'));
        $this->assertNull($mapper->normalizeMmsi('12345'));
        $this->assertNull($mapper->normalizeMmsi('ABC525001'));
        $this->assertSame('525022306', $mapper->normalizeMmsi(525022306));

        // Corrupt future timestamp (>5m ahead) rejected
        $this->assertNull($mapper->parseObservedTimestamp(now()->addHours(2)->utc()->toIso8601String()));
        $this->assertNull($mapper->parseObservedTimestamp('not-a-timestamp'));

        // Valid=false AIS flag rejected cleanly
        $this->assertNull($mapper->mapWebSocketEvent([
            'type' => 'event',
            'time' => $validTime,
            'mmsi' => 525022306,
            'lat' => -6.10,
            'lon' => 106.88,
            'message' => ['Valid' => false],
        ]));
    }

    public function test_clamps_bounding_boxes_strictly_within_tier_area_cap(): void
    {
        $mapper = new OpenWatersPayloadMapper();

        $boxes = [
            [-6.25, 106.60, -5.80, 107.15], // ~0.25 sq deg (Priok)
            [-15.0, 90.0, 10.0, 145.0],     // 1375 sq deg (huge invalid whole-country box)
            [-7.35, 112.40, -6.90, 113.00], // ~0.27 sq deg (Perak)
        ];

        $clamped = $mapper->clampBoundingBoxesToAreaLimit($boxes, 100.0);

        $this->assertCount(2, $clamped);
        $this->assertSame([-6.25, 106.6, -5.8, 107.15], $clamped[0]);
        $this->assertSame([-7.35, 112.4, -6.9, 113.0], $clamped[1]);
    }

    public function test_websocket_client_parses_ping_pong_json_and_close_frames_from_memory_stream(): void
    {
        $stream = fopen('php://memory', 'w+b');
        $writeStream = fopen('php://memory', 'w+b');
        $this->assertIsResource($stream);
        $this->assertIsResource($writeStream);

        $welcomeJson = json_encode(['type' => 'welcome', 'role' => 'anonymous', 'limits' => ['area' => 100, 'mmsis' => 10]]);
        $eventJson = json_encode(['type' => 'event', 'mmsi' => 525022306, 'lat' => -7.2, 'lon' => 112.7]);

        fwrite($stream, OpenWatersWebSocketClient::encodeServerFrame(0x9, 'heartbeat'));
        fwrite($stream, OpenWatersWebSocketClient::encodeServerFrame(0x1, (string) $welcomeJson));
        fwrite($stream, OpenWatersWebSocketClient::encodeServerFrame(0x1, (string) $eventJson));
        fwrite($stream, OpenWatersWebSocketClient::encodeServerFrame(0x8, pack('n', 1000)));
        rewind($stream);

        $client = new OpenWatersWebSocketClient();
        $client->attachStream($stream, $writeStream);

        $first = $client->receiveNext();
        $second = $client->receiveNext();
        $third = $client->receiveNext();

        $this->assertSame('json', $first['kind']);
        $this->assertSame('welcome', $first['message']['type']);
        $this->assertSame('json', $second['kind']);
        $this->assertSame(525022306, $second['message']['mmsi']);
        $this->assertSame('close', $third['kind']);
        $this->assertSame(1000, $third['code']);

        // Verify Pong frame (FIN=1, opcode=0xA => first byte 0x8A) was emitted to writeStream.
        rewind($writeStream);
        $writtenBytes = stream_get_contents($writeStream);
        $this->assertGreaterThan(2, strlen((string) $writtenBytes));
        $this->assertSame(0x8A, ord($writtenBytes[0]));

        // Verify RFC 6455 Section 1.3 official Sec-WebSocket-Accept test vector.
        $this->assertSame(
            's3pPLMBiTxaQ9kYGzzhZRbK+xOo=',
            OpenWatersWebSocketClient::computeAcceptKey('dGhlIHNhbXBsZSBub25jZQ==')
        );

        $client->close();
    }
}
