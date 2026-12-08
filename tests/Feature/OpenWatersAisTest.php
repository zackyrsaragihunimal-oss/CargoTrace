<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselPosition;
use App\Models\Voyage;
use App\Services\Ais\OpenWatersAisProvider;
use App\Services\Ais\OpenWatersWebSocketClient;
use App\Services\AisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class OpenWatersAisTest extends TestCase
{
    use RefreshDatabase;

    public function test_openwaters_driver_fetches_persists_deduplicates_and_isolates_from_mock_positions(): void
    {
        config()->set('cargotrace.ais.driver', 'openwaters');
        config()->set('cargotrace.ais.openwaters.rest_url', 'https://ais.openwaters.io/v1');

        $vessel = Vessel::factory()->create([
            'name' => 'MV Surabaya Live',
            'mmsi' => '525022306',
        ]);
        $voyage = Voyage::factory()->create([
            'vessel_id' => $vessel->id,
            'status' => 'UNDERWAY',
        ]);
        $shipment = Shipment::factory()->create([
            'vessel_id' => $vessel->id,
            'voyage_id' => $voyage->id,
            'current_status' => 'BOOKED',
        ]);

        // Pre-existing mock row from earlier demo mode must NEVER leak when driver=openwaters.
        VesselPosition::create([
            'vessel_id' => $vessel->id,
            'voyage_id' => $voyage->id,
            'latitude' => -1.1111,
            'longitude' => 104.1111,
            'source_provider' => 'MOCK_AIS',
            'feed_status' => 'MOCK',
            'is_mock' => true,
            'observed_at' => now()->subMinute(),
            'fetched_at' => now()->subMinute(),
        ]);

        $seenIso = now()->subMinutes(3)->utc()->toIso8601String();
        Http::fake([
            'https://ais.openwaters.io/v1/vessels/525022306' => Http::response([
                'type' => 'Feature',
                'id' => 525022306,
                'attribution' => ['aishub' => 'Open Waters AIS (https://openwaters.io/ais/). AISHub'],
                'geometry' => ['type' => 'Point', 'coordinates' => [112.7089533, -7.1886717]],
                'properties' => [
                    'mmsi' => 525022306,
                    'name' => 'MV.FLORES MANDIRI',
                    'sog' => 12.6,
                    'cog' => 94.2,
                    'heading' => 95,
                    'nav_status' => 0,
                    'seen' => $seenIso,
                    'source' => 'aishub',
                ],
            ], 200),
        ]);

        $aisService = app(AisService::class);
        $first = $aisService->getVesselStatus($vessel, $voyage, true);
        $second = $aisService->getVesselStatus($vessel, $voyage, true);

        $this->assertTrue($first['available']);
        $this->assertFalse($first['is_mock']);
        $this->assertSame('LIVE', $first['feed_status']);
        $this->assertSame('OPEN_WATERS_AIS', $first['source_provider']);
        $this->assertSame('aishub', $first['upstream_source']);
        $this->assertEqualsWithDelta(-7.1886717, $first['latitude'], 0.0001);
        $this->assertEqualsWithDelta(112.7089533, $first['longitude'], 0.0001);

        // Deduplication ensures repeated identical timestamp only writes 1 real record.
        $this->assertSame(1, VesselPosition::where('vessel_id', $vessel->id)->where('is_mock', false)->count());
        $this->assertSame('LIVE', $second['feed_status']);

        // Receiving AIS telemetry never alters business/booking operational status.
        $this->assertSame('BOOKED', $shipment->fresh()->current_status);
        $this->assertSame('UNDERWAY', $voyage->fresh()->status);
    }

    public function test_openwaters_driver_classifies_no_coverage_offline_delayed_stale_and_mock_distinctly(): void
    {
        config()->set('cargotrace.ais.driver', 'openwaters');

        $unknownVessel = Vessel::factory()->create(['mmsi' => '525019109']);
        Http::fake([
            'https://ais.openwaters.io/v1/vessels/525019109' => Http::response(['error' => 'unknown vessel'], 404),
        ]);

        $noCov = app(AisService::class)->getVesselStatus($unknownVessel, null, true);
        $this->assertFalse($noCov['available']);
        $this->assertSame('NO_COVERAGE', $noCov['feed_status']);
        $this->assertSame('OPENWATERS_UNKNOWN_VESSEL', $noCov['status_reason']);
        $this->assertNull($noCov['latitude']);

        $ais = app(AisService::class);
        $this->assertSame('LIVE', $ais->classifyDisplayStatus(now()->subMinutes(5), false, true));
        $this->assertSame('DELAYED', $ais->classifyDisplayStatus(now()->subMinutes(45), false, true));
        $this->assertSame('STALE', $ais->classifyDisplayStatus(now()->subHours(8), false, true));
        $this->assertSame('OFFLINE', $ais->classifyDisplayStatus(now()->subHours(36), false, true));
        $this->assertSame('MOCK', $ais->classifyDisplayStatus(now()->subMinutes(1), true, true));
        $this->assertSame('NO_COVERAGE', $ais->classifyDisplayStatus(null, false, false));
    }

    public function test_worker_command_runs_rest_snapshot_and_mocked_websocket_stream_with_dedup_and_reconnect(): void
    {
        config()->set('cargotrace.ais.driver', 'openwaters');
        config()->set('cargotrace.ais.openwaters.reconnect_initial_seconds', 1);
        config()->set('cargotrace.ais.openwaters.corridor_bboxes', [
            'tanjung_perak' => [-7.35, 112.40, -6.90, 113.00],
        ]);

        $vessel = Vessel::factory()->create(['mmsi' => '525022306', 'is_active' => true]);
        $seenIso = now()->subMinutes(2)->utc()->toIso8601String();

        Http::fake([
            'https://ais.openwaters.io/v1/vessels*' => Http::response([
                'type' => 'FeatureCollection',
                'attribution' => ['aishub' => 'Open Waters AIS · AISHub'],
                'features' => [
                    [
                        'type' => 'Feature',
                        'id' => 525022306,
                        'geometry' => ['type' => 'Point', 'coordinates' => [112.72, -7.20]],
                        'properties' => ['mmsi' => 525022306, 'name' => 'MV.FLORES MANDIRI', 'sog' => 8.2, 'seen' => $seenIso, 'source' => 'aishub'],
                    ],
                ],
            ], 200),
        ]);

        // 1. Test snapshot-only cron fallback mode
        $this->artisan('ais:stream-worker', ['--snapshot-only' => true])
            ->assertExitCode(0);
        $this->assertSame(1, VesselPosition::where('vessel_id', $vessel->id)->where('is_mock', false)->count());

        // 2. Test WebSocket worker mode (welcome + live event + duplicate event + reconnect after close)
        $wsSeen = now()->subMinute()->utc()->toIso8601String();
        $mockWs = Mockery::mock(OpenWatersWebSocketClient::class);
        $mockWs->shouldReceive('connect')->twice();
        $mockWs->shouldReceive('setReadTimeout')->twice();
        $mockWs->shouldReceive('sendJson')->once();
        $mockWs->shouldReceive('close')->atLeast()->once();
        $mockWs->shouldReceive('receiveNext')->andReturn(
            ['kind' => 'json', 'message' => ['type' => 'welcome', 'role' => 'anonymous', 'limits' => ['area' => 100, 'mmsis' => 10]]],
            ['kind' => 'json', 'message' => [
                'type' => 'event',
                'id' => 'evt-ws-001',
                'time' => $wsSeen,
                'source' => 'aisstream',
                'mmsi' => 525022306,
                'msg_type' => 'PositionReport',
                'lat' => -7.195,
                'lon' => 112.715,
                'message' => ['Valid' => true, 'Sog' => 9.5, 'Cog' => 180.0, 'TrueHeading' => 182, 'NavigationalStatus' => 0],
            ]],
            ['kind' => 'close', 'code' => 1006], // Triggers reconnect path
            ['kind' => 'json', 'message' => [
                'type' => 'event',
                'id' => 'evt-ws-001',
                'time' => $wsSeen,
                'source' => 'aisstream',
                'mmsi' => 525022306,
                'msg_type' => 'PositionReport',
                'lat' => -7.195,
                'lon' => 112.715,
                'message' => ['Valid' => true, 'Sog' => 9.5, 'Cog' => 180.0, 'TrueHeading' => 182, 'NavigationalStatus' => 0],
            ]]
        );

        $this->app->instance(OpenWatersWebSocketClient::class, $mockWs);

        $this->artisan('ais:stream-worker', ['--max-messages' => 3, '--duration' => 5])
            ->assertExitCode(0);

        $summary = app(AisService::class)->getWorkerStatusSummary();
        $this->assertFalse($summary['running']);
        $this->assertGreaterThanOrEqual(1, $summary['reconnect_attempts']);
        $this->assertSame(1, $summary['events_persisted']);
        $this->assertSame(1, $summary['events_duplicated']);
        $this->assertSame(2, VesselPosition::where('vessel_id', $vessel->id)->where('is_mock', false)->count());
    }

    public function test_ais_rbac_restricts_customer_refresh_unauthorized_vessels_and_never_leaks_api_key(): void
    {
        $secretToken = 'ow_secret_test_token_never_leak_98765';
        config()->set('cargotrace.ais.driver', 'openwaters');
        config()->set('cargotrace.ais.api_key', $secretToken);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customerA = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $origin = Location::factory()->create(['city' => 'Jakarta', 'latitude' => -6.1045, 'longitude' => 106.8832]);
        $dest = Location::factory()->create(['city' => 'Surabaya', 'latitude' => -7.2036, 'longitude' => 112.7327]);

        $customerVessel = Vessel::factory()->create(['mmsi' => '525022306']);
        $unrelatedVessel = Vessel::factory()->create(['mmsi' => '525999888']);

        Shipment::factory()->create([
            'customer_id' => $customerA->id,
            'operator_id' => $operator->id,
            'vessel_id' => $customerVessel->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
        ]);

        Http::fake([
            'https://ais.openwaters.io/v1/*' => Http::response(['error' => 'unknown vessel'], 404),
        ]);

        // RBAC enforcement
        $this->actingAs($customerA)->post(route('vessels.ais-refresh', $customerVessel))->assertForbidden();
        $this->actingAs($customerA)->post(route('vessels.ais-corridors-sync'))->assertForbidden();
        $this->actingAs($customerA, 'sanctum')->getJson('/api/ais/overview')->assertForbidden();
        $this->actingAs($customerA, 'sanctum')->postJson("/api/vessels/{$customerVessel->id}/position")->assertForbidden();
        $this->actingAs($customerA, 'sanctum')->getJson("/api/vessels/{$unrelatedVessel->id}/position")->assertForbidden();

        // Customer CAN view AIS for their own shipment vessel, without worker internals or key leaks
        $custPosRes = $this->actingAs($customerA, 'sanctum')->getJson("/api/vessels/{$customerVessel->id}/position");
        $custPosRes->assertOk()->assertJsonMissingPath('ais.worker_status');
        $this->assertStringNotContainsString($secretToken, $custPosRes->getContent());

        // Operator & Admin CAN trigger corridor sync and view overview without leaking secret key
        $this->actingAs($operator, 'sanctum')->getJson('/api/ais/overview')
            ->assertOk()
            ->assertJsonPath('worker.api_key_configured', true);
        $this->assertStringNotContainsString($secretToken, $this->actingAs($operator, 'sanctum')->getJson('/api/ais/overview')->getContent());

        foreach ([route('dashboard'), route('vessels.index'), route('vessels.show', $customerVessel)] as $page) {
            $html = $this->actingAs($admin)->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsString($secretToken, $html);
        }

        $scrubbed = OpenWatersAisProvider::scrubSecrets("Authorization: Bearer {$secretToken} timeout on {$secretToken}");
        $this->assertStringNotContainsString($secretToken, $scrubbed);
    }
}
