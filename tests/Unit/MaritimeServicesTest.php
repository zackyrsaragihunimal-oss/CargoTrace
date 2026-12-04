<?php

namespace Tests\Unit;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\Vessel;
use App\Models\VesselPosition;
use App\Models\Voyage;
use App\Services\AisService;
use App\Services\ExternalWeatherService;
use App\Services\MaritimeNewsService;
use App\Services\ShipmentMapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MaritimeServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ais_service_handles_unconfigured_api_key_without_inventing_coordinates(): void
    {
        config()->set('cargotrace.ais.driver', 'aishub');
        config()->set('cargotrace.ais.api_key', '');

        $vessel = Vessel::factory()->create();
        $result = app(AisService::class)->getVesselStatus($vessel, null, true);

        $this->assertFalse($result['available']);
        $this->assertSame('UNAVAILABLE', $result['feed_status']);
        $this->assertSame('AWAITING_API_KEY', $result['status_reason']);
        $this->assertNull($result['latitude']);
        $this->assertNull($result['longitude']);
    }

    public function test_ais_service_classifies_freshness_states_accurately(): void
    {
        $ais = app(AisService::class);

        $this->assertSame('LIVE', $ais->classifyFreshness(now()->subMinutes(5)));
        $this->assertSame('DELAYED', $ais->classifyFreshness(now()->subMinutes(45)));
        $this->assertSame('STALE', $ais->classifyFreshness(now()->subHours(8)));
        $this->assertSame('UNAVAILABLE', $ais->classifyFreshness(now()->subDays(3)));
        $this->assertSame('UNAVAILABLE', $ais->classifyFreshness(null));
    }

    public function test_mock_ais_provider_persists_demo_position_without_altering_shipment_status(): void
    {
        config()->set('cargotrace.ais.driver', 'mock');

        $origin = Location::factory()->create(['city' => 'Jakarta', 'latitude' => -6.1045, 'longitude' => 106.8832]);
        $dest = Location::factory()->create(['city' => 'Surabaya', 'latitude' => -7.2036, 'longitude' => 112.7327]);
        $voyage = Voyage::factory()->create([
            'origin_port_id' => $origin->id,
            'destination_port_id' => $dest->id,
            'status' => 'UNDERWAY',
            'actual_departure_at' => now()->subHours(6),
            'scheduled_arrival_at' => now()->addHours(18),
        ]);
        $shipment = Shipment::factory()->create([
            'vessel_id' => $voyage->vessel_id,
            'voyage_id' => $voyage->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'current_status' => 'BOOKED',
        ]);

        $status = app(AisService::class)->getVesselStatus($voyage->vessel, $voyage, true);

        $this->assertTrue($status['available']);
        $this->assertTrue($status['is_mock']);
        $this->assertSame('MOCK_AIS', $status['source_provider']);
        $this->assertSame('BOOKED', $shipment->fresh()->current_status);
    }

    public function test_maritime_news_service_parses_rss_and_handles_offline_failure(): void
    {
        Location::factory()->create(['city' => 'Jakarta', 'name' => 'Pelabuhan Tanjung Priok Jakarta', 'unlocode' => 'IDTPP', 'is_sea_port' => true, 'is_active' => true]);

        Http::fake([
            'https://gcaptain.com/*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><rss><channel><item><title>Container Traffic Rises in Jakarta Tanjung Priok</title><link>https://gcaptain.com/jakarta-port-update</link><description>Terminal berth expansion continues.</description><pubDate>Thu, 03 Dec 2026 08:00:00 GMT</pubDate></item></channel></rss>',
                200
            ),
            '*' => Http::response('Service unavailable', 503),
        ]);

        $newsService = app(MaritimeNewsService::class);
        $result = $newsService->getLatestNews(10, null, true);

        $this->assertTrue($result['available']);
        $this->assertCount(1, $result['items']);
        $this->assertSame('Jakarta', $result['items']->first()->port?->city);

        // Deduplication when re-synced.
        $secondSync = $newsService->syncFeeds();
        $this->assertSame(0, $secondSync['inserted']);
    }

    public function test_weather_service_retrieves_marine_metrics_and_handles_failures(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 29.4,
                    'wind_speed_10m' => 18.2,
                    'wind_direction_10m' => 125,
                    'precipitation' => 0.4,
                    'weather_code' => 2,
                    'time' => '2026-12-04T09:00',
                ],
            ], 200),
            'https://marine-api.open-meteo.com/*' => Http::response([
                'current' => [
                    'wave_height' => 1.35,
                    'wave_period' => 6.2,
                ],
            ], 200),
        ]);

        $weather = app(ExternalWeatherService::class)->getConditionsForCoordinates(-6.1045, 106.8832, 'Jakarta');

        $this->assertTrue($weather['available']);
        $this->assertSame(29.4, $weather['temperature_c']);
        $this->assertSame(1.35, $weather['wave_height_m']);
        $this->assertSame(125, $weather['wind_direction_deg']);
    }

    public function test_shipment_map_supports_international_ports_and_stored_ais_without_fake_coords(): void
    {
        $origin = Location::factory()->create(['city' => 'Jakarta', 'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -6.1045, 'longitude' => 106.8832]);
        $dest = Location::factory()->create(['city' => 'Singapore', 'country' => 'Singapore', 'country_code' => 'SG', 'latitude' => 1.2644, 'longitude' => 103.8220]);
        $vessel = Vessel::factory()->create(['name' => 'MV Strait Runner']);

        VesselPosition::create([
            'vessel_id' => $vessel->id,
            'latitude' => -1.5000,
            'longitude' => 105.2000,
            'speed_knots' => 17.4,
            'course_deg' => 340,
            'source_provider' => 'MOCK_AIS',
            'feed_status' => 'LIVE',
            'is_mock' => true,
            'observed_at' => now(),
            'fetched_at' => now(),
        ]);

        $shipment = Shipment::factory()->create([
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'vessel_id' => $vessel->id,
            'current_status' => 'IN_TRANSIT',
        ]);

        $map = app(ShipmentMapService::class)->buildOne($shipment);

        $this->assertSame(1.2644, $map['destination']['lat']);
        $this->assertSame('MV Strait Runner', $map['ais_position']['vessel_name']);
        $this->assertFalse($map['current']['coordinates_available']);
    }
}
