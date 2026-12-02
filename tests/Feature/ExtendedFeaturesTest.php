<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\ShipmentMapService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExtendedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_exception_recording_and_customer_restriction(): void
    {
        $admin = $this->makeUser('admin', 'id');
        $operator = $this->makeUser('operator', 'en');
        $customer = $this->makeUser('customer', 'en');
        $shipment = $this->makeShipment($customer, $operator);

        // Customer cannot record an exception manually.
        $this->actingAs($customer)
            ->post(route('exceptions.store'), [
                'shipment_id' => $shipment->id,
                'exception_code' => 'DAMAGED',
                'title' => 'Box damaged',
                'severity' => 'HIGH',
            ])
            ->assertForbidden();

        // Operator can record an exception with CRITICAL severity.
        $this->actingAs($operator)
            ->post(route('exceptions.store'), [
                'shipment_id' => $shipment->id,
                'exception_code' => 'CUSTOMS_HOLD',
                'title' => 'Customs hold at port',
                'description' => 'Awaiting manifest inspection.',
                'severity' => 'CRITICAL',
            ])
            ->assertRedirect(route('exceptions.index'));

        $this->assertDatabaseHas('shipment_exceptions', [
            'shipment_id' => $shipment->id,
            'exception_code' => 'CUSTOMS_HOLD',
            'severity' => 'CRITICAL',
            'status' => 'OPEN',
            'assigned_to' => $operator->id,
        ]);

        // English customer & admin receive translated notifications.
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'EXCEPTION_CREATED',
            'title' => 'Shipment exception reported',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'EXCEPTION_CREATED',
        ]);
    }

    public function test_bilingual_dashboards_render_jek_assistant_and_map(): void
    {
        foreach (['id', 'en'] as $locale) {
            foreach (['admin', 'operator', 'customer'] as $role) {
                $user = $this->makeUser($role, $locale);

                $response = $this->actingAs($user)->get(route('dashboard'));
                $response->assertOk()
                    ->assertSee('JEK Live Assistant')
                    ->assertSee('data-jek-assistant')
                    ->assertSee($locale === 'id' ? 'Mode Informasi' : 'Info Mode');
            }
        }
    }


    public function test_map_does_not_invent_coordinates_for_unmapped_tracking_events(): void
    {
        $customer = $this->makeUser('customer', 'en');
        $shipment = $this->makeShipment($customer);

        $shipment->trackingEvents()->create([
            'event_type' => 'PICKUP',
            'status' => 'PICKED_UP',
            'event_at' => now(),
            'location_name' => 'Lokasi Yang Tidak Terdaftar',
        ]);

        $map = app(ShipmentMapService::class)->buildOne($shipment->fresh());

        $this->assertSame('event_based', $map['tracking_mode']);
        $this->assertNull($map['events'][0]['lat']);
        $this->assertNull($map['events'][0]['lng']);
        $this->assertNull($map['current']['lat']);
        $this->assertFalse($map['current']['coordinates_available']);
    }

    public function test_shipment_detail_renders_map_and_handles_external_weather_failure(): void
    {
        Http::fake([
            '*' => Http::response(['error' => true], 500),
        ]);

        $customer = $this->makeUser('customer', 'en');
        $shipment = $this->makeShipment($customer);

        $response = $this->actingAs($customer)->get(route('shipments.show', $shipment));

        $response->assertOk()
            ->assertSee('data-indonesia-map')
            ->assertSee('Indonesia National Shipment Route Map')
            ->assertSee('External weather data is currently unavailable.');
    }

    public function test_shipment_creation_supports_optional_cargo_items(): void
    {
        $operator = $this->makeUser('operator', 'id');
        $customer = $this->makeUser('customer', 'id');
        $carrier = Carrier::create(['code' => 'C-ITEM', 'name' => 'Item Carrier', 'is_active' => true]);
        $origin = Location::create([
            'code' => 'ORI-1', 'name' => 'Jakarta Hub', 'location_type' => 'HUB',
            'city' => 'Jakarta', 'country' => 'Indonesia', 'is_active' => true,
        ]);
        $destination = Location::create([
            'code' => 'DST-1', 'name' => 'Surabaya Port', 'location_type' => 'PORT',
            'city' => 'Surabaya', 'country' => 'Indonesia', 'is_active' => true,
        ]);

        $this->actingAs($operator)->post(route('shipments.store'), [
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'expected_departure_at' => '2026-11-28 08:00:00',
            'expected_arrival_at' => '2026-11-30 16:00:00',
            'items' => [
                [
                    'item_name' => 'LED Monitor',
                    'description' => 'Fragile box',
                    'quantity' => 5,
                    'unit_weight_kg' => 4.5,
                    'unit_volume_m3' => 0.12,
                ],
            ],
        ])->assertRedirect(route('shipments.index'));

        $this->assertDatabaseHas('shipment_items', [
            'item_name' => 'LED Monitor',
            'quantity' => 5,
        ]);
    }

    private function makeUser(string $role, string $lang = 'id'): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'is_active' => true,
            'preferred_language' => $lang,
        ])->save();

        return $user;
    }

    private function makeShipment(User $customer, ?User $operator = null): Shipment
    {
        $carrier = Carrier::create(['code' => 'C-' . uniqid(), 'name' => 'Carrier Test', 'is_active' => true]);
        $origin = Location::create([
            'code' => 'O-' . uniqid(), 'name' => 'Jakarta Hub', 'location_type' => 'HUB',
            'city' => 'Jakarta', 'country' => 'Indonesia', 'latitude' => -6.12, 'longitude' => 106.88, 'is_active' => true,
        ]);
        $destination = Location::create([
            'code' => 'D-' . uniqid(), 'name' => 'Medan Port', 'location_type' => 'PORT',
            'city' => 'Medan', 'country' => 'Indonesia', 'latitude' => 3.78, 'longitude' => 98.68, 'is_active' => true,
        ]);

        return Shipment::create([
            'shipment_number' => 'CT-EXT-' . strtoupper(uniqid()),
            'customer_id' => $customer->id,
            'operator_id' => $operator?->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'General Cargo',
            'expected_departure_at' => '2026-11-28 08:00:00',
            'expected_arrival_at' => '2026-11-30 16:00:00',
            'estimated_arrival_at' => '2026-11-30 16:00:00',
            'current_status' => 'IN_TRANSIT',
        ]);
    }
}
