<?php

namespace Tests\Feature;

use App\Events\MaritimeNewsUpdated;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\MaritimeNews;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\Vessel;
use App\Services\Ais\OpenWatersAisProvider;
use App\Services\ExternalWeatherService;
use App\Services\MaritimeNewsService;
use App\Services\ShipmentDelayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReportsAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function createRouteFixture(): array
    {
        $carrier = Carrier::factory()->create(['is_active' => true, 'name' => 'PT Pelni Cargo']);
        $origin = Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'unlocode' => 'IDTPP',
            'name' => 'Pelabuhan Tanjung Priok',
            'city' => 'Jakarta',
            'latitude' => -6.1030,
            'longitude' => 106.8830,
            'is_active' => true,
        ]);
        $dest = Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'unlocode' => 'IDSUB',
            'name' => 'Pelabuhan Tanjung Perak',
            'city' => 'Surabaya',
            'latitude' => -7.2000,
            'longitude' => 112.7330,
            'is_active' => true,
        ]);
        $vessel = Vessel::create([
            'imo_number' => 'IMO9876543',
            'name' => 'MV Nusantara Jaya',
            'vessel_type' => 'CONTAINER_SHIP',
            'carrier_id' => $carrier->id,
            'capacity_teu' => 1800,
            'operational_status' => 'AT_SEA',
            'is_active' => true,
        ]);

        return [$carrier, $origin, $dest, $vessel];
    }

    public function test_reports_enforce_rbac_filter_datasets_and_export_safe_csv_and_valid_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operatorA = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $operatorB = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customerA = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customerB = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        [$carrier, $origin, $dest, $vessel] = $this->createRouteFixture();

        Shipment::factory()->create([
            'shipment_number' => 'CT-OP-2026-001',
            'customer_id' => $customerA->id,
            'operator_id' => $operatorA->id,
            'carrier_id' => $carrier->id,
            'vessel_id' => $vessel->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => '=CMD|formulaInjectionTest',
            'current_status' => 'IN_TRANSIT',
        ]);

        Shipment::factory()->create([
            'shipment_number' => 'CT-MAR-2026-999',
            'customer_id' => $customerB->id,
            'operator_id' => $operatorB->id,
            'carrier_id' => $carrier->id,
            'vessel_id' => $vessel->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Demo Containers',
            'current_status' => 'DELIVERED',
        ]);

        // Admin sees both operational and demo shipments.
        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('CT-OP-2026-001')
            ->assertSee('CT-MAR-2026-999');

        // Dataset filter: demo only.
        $this->actingAs($admin)
            ->get(route('reports.index', ['dataset' => 'demo']))
            ->assertOk()
            ->assertSee('CT-MAR-2026-999')
            ->assertDontSee('CT-OP-2026-001');

        // Operator A sees only CT-OP-2026-001.
        $this->actingAs($operatorA)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('CT-OP-2026-001')
            ->assertDontSee('CT-MAR-2026-999');

        // Customer A sees only CT-OP-2026-001, including inside PDF/CSV exports.
        $csvResponse = $this->actingAs($customerA)->get(route('reports.export.csv'));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $csvBody = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvBody);
        $this->assertStringContainsString('CT-OP-2026-001', $csvBody);
        $this->assertStringNotContainsString('CT-MAR-2026-999', $csvBody);

        // Formula-injection safety check with Admin exporting malicious customer name.
        $customerA->update(['name' => '=HYPERLINK("http://bad.test")']);
        $safeCsv = $this->actingAs($admin)->get(route('reports.export.csv'))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $safeCsv);

        // PDF generation check.
        $pdfResponse = $this->actingAs($customerA)->get(route('reports.export.pdf'));
        $pdfResponse->assertOk();
        $this->assertSame('application/pdf', $pdfResponse->headers->get('Content-Type'));
        $pdfBytes = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfBytes);
        $this->assertStringEndsWith('%%EOF', trim((string) $pdfBytes));
        $this->assertStringContainsString('CT-OP-2026-001', (string) $pdfBytes);
        $this->assertStringNotContainsString('CT-MAR-2026-999', (string) $pdfBytes);

        $this->assertTrue(AuditLog::where('action', 'report.export_csv')->exists());
        $this->assertTrue(AuditLog::where('action', 'report.export_pdf')->exists());
    }

    public function test_settings_profile_password_and_admin_system_settings_work_with_rbac(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'password' => Hash::make('OldPass123!'),
            'preferred_language' => 'id',
        ]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        // All roles access /settings, only Admin sees system section.
        $this->actingAs($customer)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee(route('settings.system.update'));

        $this->actingAs($admin)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee(route('settings.system.update'));

        // Profile update & language preference switch.
        $this->actingAs($customer)
            ->put(route('settings.profile.update'), [
                'name' => 'Pelanggan Updated',
                'phone' => '+628123456789',
                'preferred_language' => 'en',
            ])
            ->assertRedirect(route('settings.index'));

        $customer->refresh();
        $this->assertSame('Pelanggan Updated', $customer->name);
        $this->assertSame('en', $customer->preferred_language);

        // Password update requires valid current_password and revokes tokens.
        $token = $admin->createToken('test-token');
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->accessToken->id]);

        $this->actingAs($admin)
            ->put(route('settings.password.update'), [
                'current_password' => 'WrongPass!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($admin)
            ->put(route('settings.password.update'), [
                'current_password' => 'OldPass123!',
                'password' => 'NewStrong123!',
                'password_confirmation' => 'NewStrong123!',
            ])
            ->assertRedirect(route('settings.index'));

        $admin->refresh();
        $this->assertTrue(Hash::check('NewStrong123!', $admin->password));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);

        // Non-admin blocked from updating system settings.
        $this->actingAs($operator)
            ->put(route('settings.system.update'), [
                'departure_delay_threshold_minutes' => 15,
                'maritime_news_limit' => 10,
                'ais_corridor_note' => 'Unauthorized update',
            ])
            ->assertForbidden();

        // Admin updates system delay threshold -> verified in ShipmentDelayService!
        $this->actingAs($admin)
            ->put(route('settings.system.update'), [
                'departure_delay_threshold_minutes' => 15,
                'maritime_news_limit' => 12,
                'ais_corridor_note' => 'Selat Malaka - Tanjung Priok',
            ])
            ->assertRedirect(route('settings.index'));

        $this->assertSame('15', (string) AppSetting::getValue('departure_delay_threshold_minutes'));

        [$carrier, $origin, $dest, $vessel] = $this->createRouteFixture();
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'operator_id' => $operator->id,
            'carrier_id' => $carrier->id,
            'vessel_id' => $vessel->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'expected_departure_at' => now()->subMinutes(20),
            'expected_arrival_at' => now()->addDays(2),
            'estimated_arrival_at' => now()->addDays(2),
            'current_status' => 'BOOKED',
        ]);
        $event = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $origin->id,
            'event_type' => 'DEPARTED',
            'status' => 'IN_TRANSIT',
            'event_at' => now(),
            'created_by' => $operator->id,
        ]);

        app(ShipmentDelayService::class)->handleDepartureDelay($shipment, $event);
        $this->assertTrue(
            ShipmentException::where('shipment_id', $shipment->id)
                ->where('exception_code', 'DEPARTURE_DELAY')
                ->exists()
        );
    }

    public function test_maritime_news_rejects_future_dates_on_ingest_and_display(): void
    {
        Cache::flush();
        Event::fake([MaritimeNewsUpdated::class]);

        $futureRfc = now('UTC')->addDays(5)->toRfc2822String();
        $validRfc = now('UTC')->subHours(2)->toRfc2822String();

        $rssXml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>gCaptain</title>
    <item>
      <title>Valid Current News</title>
      <link>https://gcaptain.com/valid-current-news/</link>
      <guid>https://gcaptain.com/?p=111</guid>
      <pubDate>{$validRfc}</pubDate>
      <description><![CDATA[<p>Current maritime update.</p>]]></description>
    </item>
    <item>
      <title>Invalid Future Timestamp News</title>
      <link>https://gcaptain.com/invalid-future-news/</link>
      <guid>https://gcaptain.com/?p=222</guid>
      <pubDate>{$futureRfc}</pubDate>
      <description><![CDATA[<p>Should not persist.</p>]]></description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://gcaptain.com/*' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
            '*' => Http::response('<rss version="2.0"><channel><title>Empty</title></channel></rss>', 200),
        ]);

        app(MaritimeNewsService::class)->syncFeeds(force: true);

        $this->assertDatabaseHas('maritime_news', ['title' => 'Valid Current News']);
        $this->assertDatabaseMissing('maritime_news', ['title' => 'Invalid Future Timestamp News']);

        // Pre-existing DB row with future date is hidden from controller queries.
        MaritimeNews::create([
            'source_name' => 'Legacy',
            'source_url' => 'https://example.test/rss',
            'article_url' => 'https://example.test/legacy-future',
            'url_hash' => hash('sha256', 'https://example.test/legacy-future'),
            'guid' => 'legacy-future',
            'guid_hash' => hash('sha256', 'legacy-future'),
            'title' => 'Corrupted Future Row',
            'category' => 'SHIPPING',
            'published_at' => now()->addDays(2),
            'fetched_at' => now(),
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)
            ->get(route('maritime-news.index'))
            ->assertOk()
            ->assertSee('Valid Current News')
            ->assertDontSee('Corrupted Future Row');
    }

    public function test_dashboard_handles_empty_shipments_without_blank_doughnut_and_renders_port_map_and_mobile_guest_images(): void
    {
        Http::fake([
            '*' => Http::response([], 503),
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ct-guest-mobile-hero', false)
            ->assertSee('jek-welcome.png', false)
            ->assertSee('id-tanjung-priok-jakarta.jpg', false);

        Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'unlocode' => 'IDTPP',
            'name' => 'Pelabuhan Tanjung Priok',
            'city' => 'Jakarta',
            'latitude' => -6.1030,
            'longitude' => 106.8830,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('data-ports=', false)
            ->assertSee('Tanjung Priok');
    }

    public function test_weather_does_not_cache_errors_and_openwaters_parses_corridor_geojson(): void
    {
        Cache::flush();

        // Weather 503 should NOT be cached so subsequent 200 succeeds.
        Http::fakeSequence('https://api.open-meteo.com/*')
            ->push([], 503)
            ->push([
                'current' => [
                    'temperature_2m' => 30.2,
                    'relative_humidity_2m' => 76,
                    'wind_speed_10m' => 15.0,
                    'wind_direction_10m' => 95,
                    'precipitation' => 0.0,
                    'weather_code' => 2,
                ],
            ], 200);
        Http::fake([
            'https://marine-api.open-meteo.com/*' => Http::response([], 200),
        ]);

        $weather = app(ExternalWeatherService::class);
        $first = $weather->getConditionsForCoordinates(-6.1030, 106.8830, 'Tanjung Priok');
        $this->assertFalse($first['available'] ?? true);

        $second = $weather->getConditionsForCoordinates(-6.1030, 106.8830, 'Tanjung Priok');
        $this->assertTrue($second['available'] ?? false);
        $this->assertSame(30.2, $second['temperature_c'] ?? null);

        // OpenWaters corridor snapshot GeoJSON parsing.
        Http::fake([
            'https://ais.openwaters.io/*' => Http::response([
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'geometry' => ['type' => 'Point', 'coordinates' => [106.9195, -6.0914]],
                        'properties' => [
                            'mmsi' => '525009999',
                            'name' => 'MV TANJUNG HARAPAN',
                            'sog' => 11.4,
                            'cog' => 245,
                            'seen' => now('UTC')->subMinutes(3)->toIso8601String(),
                        ],
                    ],
                ],
            ], 200),
        ]);

        config()->set('cargotrace.ais.driver', 'openwaters');
        config()->set('cargotrace.ais.openwaters.rest_url', 'https://ais.openwaters.io/v1');
        $snapshot = app(OpenWatersAisProvider::class)->fetchAreaSnapshot([-6.5, 106.0, -5.5, 107.5], '24h');
        $this->assertTrue($snapshot['ok']);
        $this->assertSame('OPENWATERS_OK', $snapshot['reason']);
        $this->assertCount(1, $snapshot['vessels']);
        $this->assertSame('MV TANJUNG HARAPAN', $snapshot['vessels'][0]['raw_payload']['vessel_name'] ?? null);
        $this->assertSame(-6.0914, $snapshot['vessels'][0]['latitude']);
        $this->assertSame(106.9195, $snapshot['vessels'][0]['longitude']);
    }
}
