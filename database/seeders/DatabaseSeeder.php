<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed core master data without injecting demo user credentials.
     */
    public function run(): void
    {
        $this->call([
            CarrierSeeder::class,
            LocationSeeder::class,
            MaritimeMasterSeeder::class,
        ]);
    }
}
