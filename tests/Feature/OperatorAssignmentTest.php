<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OperatorAssignmentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_assign_operator_to_shipment()
    {
        // Create admin and operator users
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        // Shipment owned by a customer
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        $payload = ['operator_id' => $operator->id];
        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/assign-operator", $payload);

        $response->assertStatus(200);
        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'operator_id' => $operator->id,
        ]);

        $auditLog = \App\Models\AuditLog::where('action', 'SHIPMENT_OPERATOR_ASSIGNED')
            ->where('entity_id', $shipment->id)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertEquals($admin->id, $auditLog->user_id);
        $this->assertEquals(['operator_id' => null], $auditLog->old_values);
        $this->assertEquals(['operator_id' => $operator->id], $auditLog->new_values);
    }

    #[Test]
    public function non_admin_cannot_assign_operator()
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);

        $payload = ['operator_id' => $operator->id];
        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/assign-operator", $payload);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('shipments', [
            'id' => $shipment->id,
            'operator_id' => $operator->id,
        ]);
    }
}
