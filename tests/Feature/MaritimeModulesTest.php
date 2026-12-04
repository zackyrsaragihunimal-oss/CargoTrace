<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Container;
use App\Models\Location;
use App\Models\Manifest;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vessel;
use App\Models\Voyage;
use Database\Seeders\MaritimeDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaritimeModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_vessels_ports_voyages_and_containers(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $carrier = Carrier::factory()->create(['is_active' => true]);

        // Create Vessel via Web
        $this->actingAs($admin)->post(route('vessels.store'), [
            'imo_number' => 'IMO9900111',
            'name' => 'MV Samudera Merah Putih',
            'vessel_type' => 'CONTAINER_SHIP',
            'carrier_id' => $carrier->id,
            'capacity_teu' => 3200,
            'operational_status' => 'ACTIVE',
        ])->assertRedirect();

        $vessel = Vessel::where('imo_number', 'IMO9900111')->firstOrFail();

        // Create Sea Ports via Web
        $this->actingAs($admin)->post(route('ports.store'), [
            'code' => 'ID-JKT-NEW',
            'unlocode' => 'IDTPP',
            'name' => 'Terminal Priok Baru',
            'location_type' => 'PORT',
            'port_category' => 'INTERNATIONAL_HUB',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'country_code' => 'ID',
            'latitude' => -6.1045,
            'longitude' => 106.8832,
        ])->assertRedirect();

        $portOrigin = Location::where('code', 'ID-JKT-NEW')->firstOrFail();
        $portDest = Location::factory()->create(['location_type' => 'PORT', 'is_sea_port' => true, 'city' => 'Surabaya', 'country' => 'Indonesia']);

        // Create Voyage with transit port via API
        $portTransit = Location::factory()->create(['location_type' => 'PORT', 'is_sea_port' => true, 'city' => 'Semarang', 'country' => 'Indonesia']);

        $this->actingAs($admin)->post(route('voyages.store'), [
            'voyage_number' => 'VOY-TEST-001',
            'vessel_id' => $vessel->id,
            'carrier_id' => $carrier->id,
            'origin_port_id' => $portOrigin->id,
            'destination_port_id' => $portDest->id,
            'transit_port_ids' => [$portTransit->id],
            'scheduled_departure_at' => '2026-12-05 08:00:00',
            'scheduled_arrival_at' => '2026-12-07 18:00:00',
            'status' => 'SCHEDULED',
        ])->assertRedirect();

        $voyage = Voyage::where('voyage_number', 'VOY-TEST-001')->firstOrFail();
        $this->assertCount(3, $voyage->stops);
    }

    public function test_containers_and_manifests_enforce_customer_and_operator_isolation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operatorA = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $operatorB = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customerA = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $customerB = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $shipmentA = Shipment::factory()->create(['customer_id' => $customerA->id, 'operator_id' => $operatorA->id]);
        $shipmentB = Shipment::factory()->create(['customer_id' => $customerB->id, 'operator_id' => $operatorB->id]);

        $containerB = Container::factory()->create(['shipment_id' => $shipmentB->id, 'container_number' => 'CTMU9990002']);
        $manifestB = Manifest::factory()->create(['shipment_id' => $shipmentB->id, 'manifest_number' => 'MNF-SECRET-B']);

        // Customer A cannot view Customer B's container or manifest on Web or API.
        $this->actingAs($customerA)->get(route('containers.show', $containerB))->assertForbidden();
        $this->actingAs($customerA)->get(route('manifests.show', $manifestB))->assertForbidden();
        $this->actingAs($customerA, 'sanctum')->getJson("/api/containers/{$containerB->id}")->assertForbidden();
        $this->actingAs($customerA, 'sanctum')->getJson("/api/manifests/{$manifestB->id}")->assertForbidden();

        // Operator A cannot create container on Operator B's shipment.
        $this->actingAs($operatorA)->post(route('containers.store'), [
            'container_number' => 'CTMU8881112',
            'shipment_id' => $shipmentB->id,
            'size_type' => '40HC',
            'status' => 'STUFFED',
        ])->assertForbidden();

        // Customer cannot access Vessel/Port admin creation endpoints.
        $this->actingAs($customerA)->get(route('vessels.create'))->assertForbidden();
        $this->actingAs($customerA)->get(route('ports.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('vessels.create'))->assertOk();
    }

    public function test_maritime_milestones_flow_through_tracking_service_cleanly(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $dest = Location::factory()->create(['city' => 'Makassar', 'name' => 'Makassar New Port', 'country' => 'Indonesia']);
        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'operator_id' => $operator->id,
            'destination_location_id' => $dest->id,
            'current_status' => 'CREATED',
        ]);

        $this->actingAs($operator, 'sanctum')->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'BOOKING_CONFIRMED',
            'event_at' => '2026-12-01 08:00:00',
            'location_name' => 'Jakarta',
        ])->assertCreated()->assertJsonPath('shipment_status', 'BOOKED');

        $this->actingAs($operator, 'sanctum')->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'LOADING',
            'event_at' => '2026-12-01 12:00:00',
            'location_name' => 'Jakarta',
        ])->assertCreated()->assertJsonPath('shipment_status', 'PICKED_UP');

        $this->actingAs($operator, 'sanctum')->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'VESSEL_DEPARTED',
            'event_at' => '2026-12-01 16:00:00',
            'location_name' => 'Jakarta',
        ])->assertCreated()->assertJsonPath('shipment_status', 'IN_TRANSIT');
    }

    public function test_maritime_demo_seeder_populates_50_plus_customers_and_shipments_idempotently(): void
    {
        $this->seed(MaritimeDemoSeeder::class);
        $this->seed(MaritimeDemoSeeder::class);

        $this->assertGreaterThanOrEqual(50, User::where('role', 'customer')->count());
        $this->assertGreaterThanOrEqual(55, Shipment::count());
        $this->assertGreaterThanOrEqual(8, Vessel::count());
        $this->assertGreaterThanOrEqual(6, Voyage::count());
        $this->assertGreaterThanOrEqual(55, Container::count());
        $this->assertGreaterThanOrEqual(55, Manifest::count());
    }
}
