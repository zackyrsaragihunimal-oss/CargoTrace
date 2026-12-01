<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        // Ensure related models exist
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $carrier = Carrier::factory()->create(['is_active' => true]);
        $origin = Location::factory()->create(['is_active' => true]);
        $destination = Location::factory()->create(['is_active' => true]);

        $shipmentNumber = 'CT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

        return [
            'shipment_number' => $shipmentNumber,
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'cargo_type' => 'General',
            'expected_departure_at' => now()->addDay(),
            'expected_arrival_at' => now()->addDays(2),
            'estimated_arrival_at' => now()->addDays(2),
            'current_status' => 'CREATED',
            'created_by' => $customer->id,
            'updated_by' => $customer->id,
        ];
    }
}
