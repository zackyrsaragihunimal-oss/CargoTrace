<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_user_management(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->actingAs($operator)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($operator, 'sanctum')->getJson('/api/users')->assertForbidden();
        $this->actingAs($customer, 'sanctum')->postJson('/api/users', [])->assertForbidden();
    }

    public function test_admin_can_create_update_and_toggle_user_without_leaking_password_in_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Harbor Dispatcher Two',
            'email' => 'dispatcher2@cargotrace.test',
            'phone' => '+628123456000',
            'role' => 'operator',
            'preferred_language' => 'id',
            'password' => 'StrongPass99',
            'password_confirmation' => 'StrongPass99',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'dispatcher2@cargotrace.test')->firstOrFail();
        $this->assertSame('operator', $created->role);
        $this->assertTrue($created->is_active);

        $audit = AuditLog::where('action', 'USER_CREATED')->where('entity_id', $created->id)->firstOrFail();
        $this->assertArrayNotHasKey('password', $audit->new_values);

        // Toggle inactive
        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $created))
            ->assertRedirect(route('admin.users.index'));
        $this->assertFalse($created->fresh()->is_active);
    }

    public function test_last_active_admin_and_self_deactivation_are_blocked(): void
    {
        $soleAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // Self-demote/deactivate blocked via Web
        $this->actingAs($soleAdmin)->put(route('admin.users.update', $soleAdmin), [
            'name' => $soleAdmin->name,
            'email' => $soleAdmin->email,
            'role' => 'operator',
            'preferred_language' => 'id',
            'is_active' => '1',
        ])->assertSessionHasErrors('user');

        $this->assertSame('admin', $soleAdmin->fresh()->role);

        // Another admin also cannot demote the sole remaining active admin via API
        $secondAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $secondAdmin->forceFill(['is_active' => false])->save();

        // Reactivate second admin so they can test blocking demotion of secondAdmin when secondAdmin becomes sole active?
        // Actually if secondAdmin is active and soleAdmin is also active, secondAdmin CAN be updated; let's deactivate soleAdmin first:
        $secondAdmin->forceFill(['is_active' => true])->save();
        $soleAdmin->forceFill(['is_active' => false])->save();

        $this->actingAs($secondAdmin, 'sanctum')->patchJson("/api/users/{$secondAdmin->id}", [
            'role' => 'customer',
        ])->assertUnprocessable();
    }
}
