<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    /**
     * Seed active maritime carriers and shipping lines idempotently.
     */
    public function run(): void
    {
        $carriers = [
            [
                'code' => 'CT-001',
                'scac_code' => 'CTMX',
                'name' => 'CargoTrace Express Line',
                'carrier_type' => 'MARITIME',
                'contact_email' => 'ops@cargotrace-line.test',
                'contact_phone' => '+622143901100',
                'website' => 'https://example.com',
                'country' => 'Indonesia',
                'is_active' => true,
            ],
            [
                'code' => 'CT-002',
                'scac_code' => 'NUSL',
                'name' => 'Nusantara Maritime Logistics',
                'carrier_type' => 'MARITIME',
                'contact_email' => 'dispatch@nusantaramaritime.test',
                'contact_phone' => '+623132902200',
                'website' => 'https://example.com',
                'country' => 'Indonesia',
                'is_active' => true,
            ],
            [
                'code' => 'CT-003',
                'scac_code' => 'GFIN',
                'name' => 'Global Ocean Freight Indonesia',
                'carrier_type' => 'MARITIME',
                'contact_email' => 'support@globalocean.test',
                'contact_phone' => '+626169403300',
                'website' => 'https://example.com',
                'country' => 'Indonesia',
                'is_active' => true,
            ],
            [
                'code' => 'MAR-SAMUDERA',
                'scac_code' => 'SMDR',
                'name' => 'Samudera Nusantara Container Line',
                'carrier_type' => 'MARITIME',
                'contact_email' => 'fleet@samuderancl.test',
                'contact_phone' => '+622143004400',
                'website' => 'https://example.com',
                'country' => 'Indonesia',
                'is_active' => true,
            ],
            [
                'code' => 'MAR-STRAIT',
                'scac_code' => 'STRL',
                'name' => 'Malacca Strait Ocean Line',
                'carrier_type' => 'MARITIME',
                'contact_email' => 'booking@straitline.test',
                'contact_phone' => '+6562205500',
                'website' => 'https://example.com',
                'country' => 'Singapore',
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(
                ['code' => $carrier['code']],
                $carrier
            );
        }
    }
}
