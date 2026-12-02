<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_only_sees_and_accesses_assigned_shipments_on_web_and_api(): void
    {
        $operatorA = $this->makeUser('operator');
        $operatorB = $this->makeUser('operator');
        $customer = $this->makeUser('customer');

        $assignedShipment = $this->makeShipment($customer, $operatorA, 'CT-RBAC-A1');
        $otherShipment = $this->makeShipment($customer, $operatorB, 'CT-RBAC-B1');
        $unassignedShipment = $this->makeShipment($customer, null, 'CT-RBAC-NONE');

        // Web index: operatorA only sees assignedShipment.
        $this->actingAs($operatorA)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertSee('CT-RBAC-A1')
            ->assertDontSee('CT-RBAC-B1')
            ->assertDontSee('CT-RBAC-NONE');

        // Web show: forbidden on unassigned or other operator shipments.
        $this->actingAs($operatorA)->get(route('shipments.show', $assignedShipment))->assertOk();
        $this->actingAs($operatorA)->get(route('shipments.show', $otherShipment))->assertForbidden();
        $this->actingAs($operatorA)->get(route('shipments.show', $unassignedShipment))->assertForbidden();

        // Web tracking store: forbidden on other/unassigned shipment.
        $this->actingAs($operatorA)
            ->post(route('shipments.tracking.store', $otherShipment), [
                'event_type' => 'BOOKING',
                'event_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertForbidden();

        // Web exception store: forbidden on other/unassigned shipment.
        $this->actingAs($operatorA)
            ->post(route('exceptions.store'), [
                'shipment_id' => $otherShipment->id,
                'exception_code' => 'PORT_CONGESTION',
                'title' => 'Unauthorized exception',
                'severity' => 'HIGH',
            ])
            ->assertForbidden();

        // API index, detail, tracking, dan exception isolation.
        Sanctum::actingAs($operatorA);
        $this->getJson('/api/shipments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.shipment_number', 'CT-RBAC-A1');

        $this->getJson("/api/shipments/{$otherShipment->id}")->assertForbidden();
        $this->getJson("/api/shipments/{$unassignedShipment->id}/tracking")->assertForbidden();
        $this->postJson("/api/shipments/{$otherShipment->id}/tracking", [
            'event_type' => 'BOOKING',
            'event_at' => now()->format('Y-m-d H:i:s'),
        ])->assertForbidden();
        $this->postJson("/api/shipments/{$otherShipment->id}/exceptions", [
            'exception_code' => 'PORT_CONGESTION',
            'title' => 'Unauthorized API exception',
            'severity' => 'HIGH',
        ])->assertForbidden();

    }

    public function test_operator_dashboard_does_not_leak_unassigned_shipments_via_fallback(): void
    {
        $operator = $this->makeUser('operator');
        $otherOperator = $this->makeUser('operator');
        $customer = $this->makeUser('customer');

        $this->makeShipment($customer, $otherOperator, 'CT-LEAK-OTHER');
        $this->makeShipment($customer, null, 'CT-LEAK-UNASSIGNED');

        $response = $this->actingAs($operator)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboards.operator')
            ->assertViewHas('mapShipments', [])
            ->assertDontSee('CT-LEAK-OTHER')
            ->assertDontSee('CT-LEAK-UNASSIGNED');
    }

    public function test_stateful_browser_session_admin_can_assign_operator_via_api(): void
    {
        $admin = $this->makeUser('admin');
        $operator = $this->makeUser('operator');
        $customer = $this->makeUser('customer');
        $shipment = $this->makeShipment($customer, null, 'CT-STATEFUL-001');

        $this->actingAs($admin)
            ->withHeaders(['Referer' => config('app.url') . '/shipments/' . $shipment->id])
            ->postJson("/api/shipments/{$shipment->id}/assign-operator", [
                'operator_id' => $operator->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'operator_id' => $operator->id,
        ]);
    }

    public function test_api_login_is_rate_limited_and_returns_429(): void
    {
        $user = $this->makeUser('customer');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'WrongPassword123',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'WrongPassword123',
        ])->assertStatus(429);
    }

    public function test_password_reset_flow_updates_password_and_revokes_tokens(): void
    {
        $user = $this->makeUser('customer');
        $user->createToken('old-device');

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $freshUser = $user->fresh();
        $this->assertTrue(Hash::check('NewPassword123', $freshUser->password));
        $this->assertSame(0, $freshUser->tokens()->count());
    }

    public function test_broadcast_channel_authorizations_enforce_roles_active_and_ownership(): void
    {
        $admin = $this->makeUser('admin');
        $inactiveAdmin = $this->makeUser('admin', false);
        $operator = $this->makeUser('operator');
        $otherOperator = $this->makeUser('operator');
        $customer = $this->makeUser('customer');
        $otherCustomer = $this->makeUser('customer');
        $shipment = $this->makeShipment($customer, $operator, 'CT-BCAST-001');

        $channels = Broadcast::getChannels();

        $userChannel = $channels['App.Models.User.{id}'];
        $this->assertTrue($userChannel($customer, $customer->id));
        $this->assertFalse($userChannel($otherCustomer, $customer->id));
        $this->assertFalse($userChannel($inactiveAdmin, $inactiveAdmin->id));

        $adminChannel = $channels['admin.dashboard'];
        $this->assertTrue($adminChannel($admin));
        $this->assertFalse($adminChannel($inactiveAdmin));
        $this->assertFalse($adminChannel($operator));
        $this->assertFalse($adminChannel($customer));

        $shipmentChannel = $channels['shipment.{id}'];
        $this->assertTrue($shipmentChannel($admin, $shipment->id));
        $this->assertTrue($shipmentChannel($operator, $shipment->id));
        $this->assertTrue($shipmentChannel($customer, $shipment->id));
        $this->assertFalse($shipmentChannel($otherOperator, $shipment->id));
        $this->assertFalse($shipmentChannel($otherCustomer, $shipment->id));
        $this->assertFalse($shipmentChannel($inactiveAdmin, $shipment->id));
        $this->assertFalse($shipmentChannel($admin, 999999));
    }

    private function makeUser(string $role, bool $active = true): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'is_active' => $active,
            'preferred_language' => 'id',
        ])->save();

        return $user;
    }

    private function makeShipment(User $customer, ?User $operator, string $number): Shipment
    {
        $carrier = Carrier::factory()->create();
        $origin = Location::factory()->create(['country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -6.12, 'longitude' => 106.88]);
        $dest = Location::factory()->create(['country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => -7.21, 'longitude' => 112.73]);

        return Shipment::create([
            'shipment_number' => $number,
            'customer_id' => $customer->id,
            'operator_id' => $operator?->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'RBAC Cargo',
            'expected_departure_at' => now()->addHours(2),
            'expected_arrival_at' => now()->addDays(2),
            'estimated_arrival_at' => now()->addDays(2),
            'current_status' => 'CREATED',
        ]);
    }
}
