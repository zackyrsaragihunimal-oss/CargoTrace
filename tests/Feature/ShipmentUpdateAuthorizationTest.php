<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShipmentUpdateAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_update_shipment()
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id, 'cargo_type' => 'Old']);

        $payload = ['cargo_type' => 'New Cargo'];
        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/shipments/{$shipment->id}", $payload);

        $response->assertStatus(200);
        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'cargo_type' => 'New Cargo',
        ]);
    }

    #[Test]
    public function operator_cannot_update_any_shipment()
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id, 'cargo_type' => 'Old', 'operator_id' => $operator->id]);

        $payload = ['cargo_type' => 'Attempted Change'];
        $response = $this->actingAs($operator, 'sanctum')
            ->patchJson("/api/shipments/{$shipment->id}", $payload);

        $response->assertStatus(403);
        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'cargo_type' => 'Old',
        ]);
    }

    #[Test]
    public function operator_cannot_update_shipment_assigned_to_another_operator()
    {
        $operatorA = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $operatorB = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id, 'operator_id' => $operatorB->id]);

        $payload = ['cargo_type' => 'Should Not Change'];
        $response = $this->actingAs($operatorA, 'sanctum')
            ->patchJson("/api/shipments/{$shipment->id}", $payload);

        $response->assertStatus(403);
        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'operator_id' => $operatorB->id,
        ]);
    }

    #[Test]
    public function customer_cannot_update_shipment()
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id, 'cargo_type' => 'Original']);

        $payload = ['cargo_type' => 'Changed'];
        $response = $this->actingAs($customer, 'sanctum')
            ->patchJson("/api/shipments/{$shipment->id}", $payload);

        $response->assertStatus(403);
        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'cargo_type' => 'Original',
        ]);
    }
}
