<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->bothify('??##'),
            'name' => $this->faker->city . ' ' . $this->faker->company, // plausible name
            'location_type' => $this->faker->randomElement(['PORT', 'HUB', 'WAREHOUSE', 'OFFICE']),
            'address' => $this->faker->streetAddress,
            'city' => $this->faker->city,
            'state_province' => $this->faker->state,
            'country' => $this->faker->country,
            'country_code' => $this->faker->countryCode,
            'latitude' => $this->faker->latitude(-90, 90),
            'longitude' => $this->faker->longitude(-180, 180),
            'is_active' => true,
        ];
    }
}
