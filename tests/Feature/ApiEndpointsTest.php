<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_register_login_user_and_logout(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'name' => 'API Customer',
            'email' => 'api-customer@example.com',
            'phone' => '08123456789',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'preferred_language' => 'en',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'api-customer@example.com',
            'password' => 'Password123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonStructure(['token']);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', 'api-customer@example.com');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_api_shipments_crud_authorization_and_filtering(): void
    {
        Http::fake(['*' => Http::response([], 200)]);

        $admin = $this->makeUser('admin');
        $operator = $this->makeUser('operator');
        $customer = $this->makeUser('customer');
        $otherCustomer = $this->makeUser('customer');

        $carrier = Carrier::create(['code' => 'CR-1', 'name' => 'Nusantara Express', 'is_active' => true]);
        $origin = Location::create([
            'code' => 'JKT', 'name' => 'Jakarta Hub', 'location_type' => 'HUB',
            'city' => 'Jakarta', 'country' => 'Indonesia', 'latitude' => -6.12, 'longitude' => 106.88, 'is_active' => true,
        ]);
        $destination = Location::create([
            'code' => 'SBY', 'name' => 'Surabaya Port', 'location_type' => 'PORT',
            'city' => 'Surabaya', 'country' => 'Indonesia', 'latitude' => -7.21, 'longitude' => 112.73, 'is_active' => true,
        ]);

        // Customer cannot create shipment.
        Sanctum::actingAs($customer);
        $this->postJson('/api/shipments', [])->assertForbidden();

        // Operator creates shipment for $customer.
        Sanctum::actingAs($operator);
        $createRes = $this->postJson('/api/shipments', [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Medical Supplies',
            'total_weight_kg' => 50,
            'total_volume_m3' => 1.2,
            'expected_departure_at' => '2026-11-28 08:00:00',
            'expected_arrival_at' => '2026-11-29 18:00:00',
        ]);

        $createRes->assertCreated()->assertJsonPath('data.current_status', 'CREATED');
        $shipmentId = $createRes->json('data.id');

        // Other customer cannot view it.
        Sanctum::actingAs($otherCustomer);
        $this->getJson("/api/shipments/{$shipmentId}")->assertForbidden();
        $this->getJson('/api/shipments')->assertOk()->assertJsonCount(0, 'data');

        // Owning customer can view it.
        Sanctum::actingAs($customer);
        $this->getJson("/api/shipments/{$shipmentId}")
            ->assertOk()
            ->assertJsonPath('map.tracking_mode', 'event_based');

        // Operator should NOT be able to update shipments via generic endpoint.
        Sanctum::actingAs($operator);
        $this->patchJson("/api/shipments/{$shipmentId}", ['cargo_type' => 'Cold Chain'])
            ->assertForbidden();
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/shipments/{$shipmentId}")->assertOk();
    }

    public function test_api_tracking_exception_and_master_resources(): void
    {
        $admin = $this->makeUser('admin');
        $operator = $this->makeUser('operator');
        $customer = $this->makeUser('customer');

        Sanctum::actingAs($operator);
        $this->postJson('/api/carriers', ['code' => 'C-NEW', 'name' => 'Forbidden'])->assertForbidden();

        Sanctum::actingAs($admin);
        $carrierRes = $this->postJson('/api/carriers', ['code' => 'C-API', 'name' => 'API Carrier']);
        $carrierRes->assertCreated();
        $carrierId = $carrierRes->json('data.id');

        $loc1 = $this->postJson('/api/locations', [
            'code' => 'MKS', 'name' => 'Makassar Port', 'location_type' => 'PORT',
            'city' => 'Makassar', 'country' => 'Indonesia', 'latitude' => -5.11, 'longitude' => 119.40,
        ])->assertCreated()->json('data.id');

        $loc2 = $this->postJson('/api/locations', [
            'code' => 'BPN', 'name' => 'Balikpapan Hub', 'location_type' => 'HUB',
            'city' => 'Balikpapan', 'country' => 'Indonesia', 'latitude' => -1.21, 'longitude' => 116.79,
        ])->assertCreated()->json('data.id');

        $shipment = Shipment::create([
            'shipment_number' => 'CT-API-001',
            'customer_id' => $customer->id,
            'operator_id' => $operator->id,
            'carrier_id' => $carrierId,
            'origin_location_id' => $loc1,
            'destination_location_id' => $loc2,
            'cargo_type' => 'Industrial Parts',
            'expected_departure_at' => '2026-11-28 08:00:00',
            'expected_arrival_at' => '2026-11-30 12:00:00',
            'estimated_arrival_at' => '2026-11-30 12:00:00',
            'current_status' => 'CREATED',
        ]);

        Sanctum::actingAs($operator);
        // Invalid jump to DELIVERY must return 422.
        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'DELIVERY',
            'event_at' => '2026-11-28 09:00:00',
        ])->assertUnprocessable();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", [
            'event_type' => 'BOOKING',
            'event_at' => '2026-11-28 07:30:00',
            'location_name' => 'Makassar',
        ])->assertCreated()->assertJsonPath('shipment_status', 'BOOKED');

        // Operator reports exception and resolves it.
        $exRes = $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'exception_code' => 'PORT_CONGESTION',
            'title' => 'Berth queue delay',
            'severity' => 'HIGH',
        ]);
        $exRes->assertCreated()->assertJsonPath('data.severity', 'HIGH');
        $exId = $exRes->json('data.id');

        // Assigned operator can view exceptions for their shipment.
        $this->getJson("/api/shipments/{$shipment->id}/exceptions")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // An operator cannot view exceptions for an unassigned shipment.
        $unassignedShipment = $shipment->replicate();
        $unassignedShipment->shipment_number = 'CT-API-UNASSIGNED';
        $unassignedShipment->operator_id = null;
        $unassignedShipment->save();

        $this->getJson("/api/shipments/{$unassignedShipment->id}/exceptions")
            ->assertForbidden();

        $this->patchJson("/api/exceptions/{$exId}", [
            'status' => 'RESOLVED',
            'resolution_notes' => 'Vessel berthed and cargo loaded.',
        ])->assertOk()->assertJsonPath('data.status', 'RESOLVED');
    }

    public function test_admin_cannot_delete_shipments_with_tracking_or_exception_history(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');

        Sanctum::actingAs($admin);

        $carrierId = $this->postJson('/api/carriers', [
            'code' => 'C-HISTORY',
            'name' => 'History Test Carrier',
        ])->assertCreated()->json('data.id');

        $originId = $this->postJson('/api/locations', [
            'code' => 'HIS-ORG',
            'name' => 'History Origin',
            'location_type' => 'PORT',
            'city' => 'Makassar',
            'country' => 'Indonesia',
        ])->assertCreated()->json('data.id');

        $destinationId = $this->postJson('/api/locations', [
            'code' => 'HIS-DST',
            'name' => 'History Destination',
            'location_type' => 'HUB',
            'city' => 'Balikpapan',
            'country' => 'Indonesia',
        ])->assertCreated()->json('data.id');

        $shipmentData = [
            'customer_id' => $customer->id,
            'carrier_id' => $carrierId,
            'origin_location_id' => $originId,
            'destination_location_id' => $destinationId,
            'cargo_type' => 'Industrial Parts',
            'expected_departure_at' => '2026-11-28 08:00:00',
            'expected_arrival_at' => '2026-11-30 12:00:00',
            'estimated_arrival_at' => '2026-11-30 12:00:00',
            'current_status' => 'CREATED',
        ];

        $trackingShipment = Shipment::create(array_merge($shipmentData, [
            'shipment_number' => 'CT-HISTORY-TRACKING',
        ]));

        \App\Models\TrackingEvent::create([
            'shipment_id' => $trackingShipment->id,
            'event_type' => 'BOOKING',
            'status' => 'BOOKED',
            'event_at' => '2026-11-28 07:30:00',
            'location_name' => 'Makassar',
        ]);

        $exceptionShipment = Shipment::create(array_merge($shipmentData, [
            'shipment_number' => 'CT-HISTORY-EXCEPTION',
        ]));

        \App\Models\ShipmentException::create([
            'shipment_id' => $exceptionShipment->id,
            'exception_code' => 'PORT_CONGESTION',
            'title' => 'Port congestion',
            'detected_at' => '2026-11-28 09:00:00',
        ]);

        $this->deleteJson("/api/shipments/{$trackingShipment->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('shipments', [
            'id' => $trackingShipment->id,
        ]);

        $this->deleteJson("/api/shipments/{$exceptionShipment->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('shipments', [
            'id' => $exceptionShipment->id,
        ]);
    }
    private function makeUser(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true])->save();
        return $user;
    }
}
