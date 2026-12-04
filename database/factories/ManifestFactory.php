<?php

namespace Database\Factories;

use App\Models\Manifest;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manifest>
 */
class ManifestFactory extends Factory
{
    protected $model = Manifest::class;

    public function definition(): array
    {
        return [
            'manifest_number' => 'MNF-' . now()->format('Ymd') . '-' . strtoupper($this->faker->unique()->bothify('????##')),
            'shipment_id' => Shipment::factory(),
            'bill_of_lading_number' => 'BL-' . strtoupper($this->faker->unique()->bothify('CT######')),
            'shipper_name' => $this->faker->company(),
            'consignee_name' => $this->faker->company(),
            'customs_status' => 'SUBMITTED',
            'total_packages' => $this->faker->numberBetween(5, 250),
            'gross_weight_kg' => $this->faker->randomFloat(3, 500, 24000),
            'total_volume_cbm' => $this->faker->randomFloat(3, 4, 64),
            'issued_at' => now(),
        ];
    }
}
