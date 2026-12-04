<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vessel>
 */
class VesselFactory extends Factory
{
    protected $model = Vessel::class;

    public function definition(): array
    {
        return [
            'imo_number' => 'IMO' . $this->faker->unique()->numerify('#######'),
            'mmsi' => $this->faker->unique()->numerify('525######'),
            'call_sign' => strtoupper($this->faker->bothify('YB??#')),
            'name' => 'MV ' . $this->faker->city() . ' Express',
            'vessel_type' => $this->faker->randomElement(['CONTAINER_SHIP', 'FEEDER', 'BULK_CARRIER', 'GENERAL_CARGO', 'RORO']),
            'flag_country' => 'Indonesia',
            'flag_code' => 'ID',
            'carrier_id' => Carrier::factory(),
            'capacity_teu' => $this->faker->numberBetween(800, 14000),
            'deadweight_tonnage' => $this->faker->randomFloat(2, 12000, 145000),
            'service_speed_knots' => $this->faker->randomFloat(2, 14, 22),
            'operational_status' => 'ACTIVE',
            'is_active' => true,
        ];
    }
}
