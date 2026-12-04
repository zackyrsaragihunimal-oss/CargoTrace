<?php

namespace Database\Factories;

use App\Models\Container;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Container>
 */
class ContainerFactory extends Factory
{
    protected $model = Container::class;

    public function definition(): array
    {
        return [
            'container_number' => strtoupper($this->faker->unique()->bothify('CTMU#######')),
            'shipment_id' => Shipment::factory(),
            'size_type' => $this->faker->randomElement(['20GP', '40GP', '40HC', '20RF', '40RF']),
            'seal_number' => 'SL-' . strtoupper($this->faker->bothify('??######')),
            'tare_weight_kg' => 3800.00,
            'max_payload_kg' => 26680.00,
            'cargo_weight_kg' => $this->faker->randomFloat(2, 4000, 24000),
            'volume_cbm' => $this->faker->randomFloat(3, 12, 65),
            'is_reefer' => false,
            'is_hazmat' => false,
            'status' => 'STUFFED',
        ];
    }
}
