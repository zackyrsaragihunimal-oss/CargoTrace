<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Container;
use App\Models\Location;
use App\Models\Manifest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Services\ExternalWeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndToEndBusinessWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_maritime_e2e_workflow_admin_operator_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $carrier = Carrier::factory()->create(['is_active' => true]);

        // 1-2. Admin creates sea ports via Web & API
        $this->actingAs($admin)->post(route('ports.store'), [
            'code' => 'ID-JKT-E2E',
            'unlocode' => 'IDTPP',
            'name' => 'Pelabuhan Tanjung Priok E2E',
            'location_type' => 'PORT',
            'port_category' => 'INTERNATIONAL_HUB',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'latitude' => -6.1045,
            'longitude' => 106.8803,
        ])->assertRedirect();
        $origin = Location::where('code', 'ID-JKT-E2E')->firstOrFail();

        $transit = Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'city' => 'Semarang',
            'country' => 'Indonesia',
            'country_code' => 'ID',
        ]);
        $destination = Location::factory()->create([
            'location_type' => 'PORT',
            'is_sea_port' => true,
            'city' => 'Surabaya',
            'country' => 'Indonesia',
            'country_code' => 'ID',
        ]);

        // 3. Admin creates vessel
        $this->actingAs($admin)->post(route('vessels.store'), [
            'imo_number' => 'IMO9988776',
            'name' => 'MV Nusantara Jaya E2E',
            'vessel_type' => 'CONTAINER_SHIP',
            'carrier_id' => $carrier->id,
            'capacity_teu' => 4500,
            'operational_status' => 'ACTIVE',
        ])->assertRedirect();
        $vessel = Vessel::where('imo_number', 'IMO9988776')->firstOrFail();

        // 4. Admin creates voyage with transit stop
        $this->actingAs($admin)->post(route('voyages.store'), [
            'voyage_number' => 'VOY-E2E-001',
            'vessel_id' => $vessel->id,
            'carrier_id' => $carrier->id,
            'origin_port_id' => $origin->id,
            'destination_port_id' => $destination->id,
            'transit_port_ids' => [$transit->id],
            'scheduled_departure_at' => '2026-12-01 08:00:00',
            'scheduled_arrival_at' => '2026-12-04 18:00:00',
            'status' => 'SCHEDULED',
        ])->assertRedirect();
        $voyage = Voyage::where('voyage_number', 'VOY-E2E-001')->firstOrFail();
        $this->assertCount(3, $voyage->stops);

        // 5. Admin creates shipment linked to Voyage (omitting vessel_id to test auto-inheritance)
        $this->actingAs($admin)->post(route('shipments.store'), [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'voyage_id' => $voyage->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Cold-Chain Seafood FCL',
            'shipping_mode' => 'FCL',
            'incoterms' => 'CIF',
            'bill_of_lading_number' => 'BOL-E2E-2026-01',
            'total_weight_kg' => 18500,
            'total_volume_m3' => 64.5,
            'expected_departure_at' => '2026-12-01 08:00:00',
            'expected_arrival_at' => '2026-12-04 18:00:00',
        ])->assertRedirect(route('shipments.index'));

        $shipment = Shipment::where('bill_of_lading_number', 'BOL-E2E-2026-01')->firstOrFail();
        $this->assertSame($vessel->id, $shipment->vessel_id);
        $this->assertSame($voyage->id, $shipment->voyage_id);

        $secondaryShipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
        ]);

        // 6. Admin assigns Container & tests container_count recount when moved between shipments
        $this->actingAs($admin)->post(route('containers.store'), [
            'container_number' => 'CTMU7770001',
            'shipment_id' => $shipment->id,
            'size_type' => '40HC',
            'seal_number' => 'SEAL-E2E-91',
            'is_reefer' => true,
            'status' => 'STUFFED',
        ])->assertRedirect();

        $container = Container::where('container_number', 'CTMU7770001')->firstOrFail();
        $this->assertSame(1, $shipment->fresh()->container_count);
        $this->assertSame($voyage->id, $container->voyage_id);

        // Move container temporarily to secondary shipment and back
        $this->actingAs($admin)->put(route('containers.update', $container), [
            'container_number' => 'CTMU7770001',
            'shipment_id' => $secondaryShipment->id,
            'size_type' => '40HC',
            'seal_number' => 'SEAL-E2E-91',
            'status' => 'STUFFED',
        ])->assertRedirect();

        $this->assertSame(0, $shipment->fresh()->container_count);
        $this->assertSame(1, $secondaryShipment->fresh()->container_count);

        $this->actingAs($admin)->put(route('containers.update', $container), [
            'container_number' => 'CTMU7770001',
            'shipment_id' => $shipment->id,
            'size_type' => '40HC',
            'seal_number' => 'SEAL-E2E-91',
            'status' => 'STUFFED',
        ])->assertRedirect();

        $this->assertSame(1, $shipment->fresh()->container_count);
        $this->assertSame(0, $secondaryShipment->fresh()->container_count);

        // 7. Admin creates Manifest
        $this->actingAs($admin)->post(route('manifests.store'), [
            'manifest_number' => 'MNF-E2E-2026-01',
            'shipment_id' => $shipment->id,
            'bill_of_lading_number' => 'BOL-E2E-2026-01',
            'shipper_name' => 'PT Bahari Ekspor Nusantara',
            'consignee_name' => 'PT Timur Sentosa',
            'customs_status' => 'SUBMITTED',
            'total_packages' => 240,
            'gross_weight_kg' => 18500,
            'total_volume_cbm' => 64.5,
        ])->assertRedirect();
        $manifest = Manifest::where('manifest_number', 'MNF-E2E-2026-01')->firstOrFail();

        // 8. Admin assigns Operator to shipment
        $this->actingAs($admin, 'sanctum')->postJson("/api/shipments/{$shipment->id}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();
        $this->assertSame($operator->id, $shipment->fresh()->operator_id);

        // 9-12. Operator executes full maritime lifecycle & triggers departure delay exception
        $milestones = [
            ['BOOKING_CONFIRMED', '2026-12-01 06:00:00', 'Pelabuhan Tanjung Priok', 'BOOKED'],
            ['LOADING', '2026-12-01 07:30:00', 'Pelabuhan Tanjung Priok Dermaga 3', 'PICKED_UP'],
            // Delayed 3 hours after 08:00 expected departure -> triggers DEPARTURE_DELAY exception
            ['VESSEL_DEPARTED', '2026-12-01 11:00:00', 'Perairan Laut Jawa', 'IN_TRANSIT'],
            ['PORT_ARRIVAL', '2026-12-03 10:00:00', 'Semarang', 'IN_TRANSIT'],
            ['PORT_ARRIVAL', '2026-12-04 17:00:00', 'Surabaya', 'ARRIVED'],
            ['DELIVERED', '2026-12-04 20:00:00', 'Terminal Petikemas Surabaya', 'DELIVERED'],
        ];

        foreach ($milestones as [$eventType, $eventAt, $locationName, $expectedStatus]) {
            $this->actingAs($operator)->post(route('shipments.tracking.store', $shipment), [
                'event_type' => $eventType,
                'event_at' => $eventAt,
                'location_name' => $locationName,
                'description' => "Milestone {$eventType}",
            ])->assertRedirect(route('shipments.show', $shipment));

            $this->assertSame($expectedStatus, $shipment->fresh()->current_status);
        }

        $delayException = ShipmentException::where('shipment_id', $shipment->id)
            ->where('exception_code', 'DEPARTURE_DELAY')
            ->firstOrFail();
        $this->assertSame('OPEN', $delayException->status);

        // Admin assigns auto-generated exception to Operator, then Operator resolves it
        $this->actingAs($admin)->patch(route('exceptions.assign', $delayException), [
            'assigned_to' => $operator->id,
        ])->assertRedirect();

        $this->actingAs($operator)->patch(route('exceptions.update', $delayException), [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Jadwal kapal disesuaikan dan kontainer tiba selamat di Tanjung Perak.',
        ])->assertRedirect();
        $this->assertSame('RESOLVED', $delayException->fresh()->status);

        // 13-16. Customer views own shipment & assets; Other Customer is isolated (403)
        $this->actingAs($customer)->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee($shipment->shipment_number)
            ->assertSee('CTMU7770001')
            ->assertSee('MNF-E2E-2026-01');
        $this->actingAs($customer)->get(route('containers.show', $container))->assertOk();
        $this->actingAs($customer)->get(route('manifests.show', $manifest))->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => 'DEPARTURE_DELAY',
        ]);

        $this->actingAs($otherCustomer)->get(route('shipments.show', $shipment))->assertForbidden();
        $this->actingAs($otherCustomer)->get(route('containers.show', $container))->assertForbidden();
        $this->actingAs($otherCustomer)->get(route('manifests.show', $manifest))->assertForbidden();
    }

    public function test_operator_self_created_shipment_remains_visible_and_manageable_on_web_and_api(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $carrier = Carrier::factory()->create(['is_active' => true]);
        $vessel = Vessel::factory()->create(['carrier_id' => $carrier->id, 'is_active' => true]);
        $origin = Location::factory()->create(['location_type' => 'PORT', 'is_sea_port' => true]);
        $dest = Location::factory()->create(['location_type' => 'PORT', 'is_sea_port' => true]);
        $voyage = Voyage::factory()->create([
            'vessel_id' => $vessel->id,
            'carrier_id' => $carrier->id,
            'origin_port_id' => $origin->id,
            'destination_port_id' => $dest->id,
        ]);

        // Web creation by Operator
        $this->actingAs($operator)->post(route('shipments.store'), [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'voyage_id' => $voyage->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Marine Valves',
            'expected_departure_at' => '2026-12-08 08:00:00',
            'expected_arrival_at' => '2026-12-10 16:00:00',
        ])->assertRedirect(route('shipments.index'));

        $webShipment = Shipment::where('cargo_type', 'Marine Valves')->firstOrFail();
        $this->assertSame($operator->id, $webShipment->operator_id);
        $this->assertSame($vessel->id, $webShipment->vessel_id);
        $this->actingAs($operator)->get(route('shipments.show', $webShipment))->assertOk();

        // API creation by Operator
        Sanctum::actingAs($operator);
        $apiResponse = $this->postJson('/api/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'voyage_id' => $voyage->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'API Reefer Spareparts',
            'expected_departure_at' => '2026-12-09 08:00:00',
            'expected_arrival_at' => '2026-12-11 16:00:00',
        ])->assertCreated();

        $apiShipmentId = $apiResponse->json('data.id');
        $this->assertSame($operator->id, $apiResponse->json('data.operator_id'));
        $this->assertSame($vessel->id, $apiResponse->json('data.vessel_id'));
        $this->getJson("/api/shipments/{$apiShipmentId}")->assertOk();
    }

    public function test_api_resource_creation_enforces_admin_role_and_writes_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        Sanctum::actingAs($operator);
        $this->postJson('/api/carriers', ['code' => 'OP-CARRIER', 'name' => 'Unauthorized Carrier'])->assertForbidden();
        $this->postJson('/api/locations', [
            'name' => 'Unauthorized Loc',
            'location_type' => 'PORT',
            'city' => 'Batam',
            'country' => 'Indonesia',
        ])->assertForbidden();

        Sanctum::actingAs($customer);
        $this->postJson('/api/carriers', ['code' => 'CUST-CARRIER', 'name' => 'Unauthorized Carrier'])->assertForbidden();

        Sanctum::actingAs($admin);
        $carrierResp = $this->postJson('/api/carriers', [
            'code' => 'ADM-LINE',
            'name' => 'PT Admin Maritime Line',
        ])->assertCreated();

        $portResp = $this->postJson('/api/ports', [
            'code' => 'ID-BTM-API',
            'unlocode' => 'IDBTH',
            'name' => 'Pelabuhan Batu Ampar API',
            'city' => 'Batam',
            'country' => 'Indonesia',
            'country_code' => 'ID',
        ])->assertCreated();

        $this->assertTrue(AuditLog::where('action', 'CARRIER_CREATED')->where('entity_id', $carrierResp->json('data.id'))->exists());
        $this->assertTrue(AuditLog::where('action', 'PORT_CREATED')->where('entity_id', $portResp->json('data.id'))->exists());
    }

    public function test_weather_service_does_not_cache_upstream_errors_and_marks_cache_status(): void
    {
        Cache::flush();

        Http::fake([
            'https://api.open-meteo.com/*' => Http::sequence()
                ->push([], 503)
                ->push([
                    'current' => [
                        'temperature_2m' => 30.2,
                        'relative_humidity_2m' => 76,
                        'wind_speed_10m' => 14.5,
                        'wind_direction_10m' => 95,
                        'precipitation' => 0.0,
                        'weather_code' => 1,
                        'time' => '2026-12-07T14:00',
                    ],
                ], 200)
                ->push([], 500),
            'https://marine-api.open-meteo.com/*' => Http::sequence()
                ->push([
                    'current' => ['wave_height' => 0.85, 'wave_period' => 5.0],
                ], 200),
        ]);

        // First call fails upstream (503) -> must NOT cache error
        $service = app(ExternalWeatherService::class);
        $failed = $service->getConditionsForCoordinates(-6.1045, 106.8803, 'Pelabuhan Tanjung Priok');

        $this->assertFalse($failed['available']);
        $this->assertFalse($failed['is_cached']);

        // Second call recovers immediately because upstream failure was never cached
        $fresh = $service->getConditionsForCoordinates(-6.1045, 106.8803, 'Pelabuhan Tanjung Priok');
        $this->assertTrue($fresh['available']);
        $this->assertFalse($fresh['is_cached']);
        $this->assertNotEmpty($fresh['fetched_at']);

        // Third call serves cached payload and flags is_cached = true
        $cached = $service->getConditionsForCoordinates(-6.1045, 106.8803, 'Pelabuhan Tanjung Priok');
        $this->assertTrue($cached['available']);
        $this->assertTrue($cached['is_cached']);
        $this->assertSame(30.2, $cached['temperature_c']);
    }
}
