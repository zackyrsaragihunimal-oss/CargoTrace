<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Vessel;
use App\Models\Voyage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voyage>
 */
class VoyageFactory extends Factory
{
    protected $model = Voyage::class;

    public function definition(): array
    {
        $departure = now()->addDay();
        $arrival = (clone $departure)->addDays(4);

        return [
            'voyage_number' => 'VOY-' . now()->format('Ym') . '-' . strtoupper($this->faker->unique()->bothify('???###')),
            'vessel_id' => Vessel::factory(),
            'carrier_id' => Carrier::factory(),
            'origin_port_id' => Location::factory(),
            'destination_port_id' => Location::factory(),
            'service_lane' => 'Nusantara Maritime Corridor',
            'scheduled_departure_at' => $departure,
            'scheduled_arrival_at' => $arrival,
            'estimated_arrival_at' => $arrival,
            'status' => 'SCHEDULED',
        ];
    }
}
