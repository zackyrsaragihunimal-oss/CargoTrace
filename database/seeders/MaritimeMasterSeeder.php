<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Models\VoyageStop;
use Illuminate\Database\Seeder;

class MaritimeMasterSeeder extends Seeder
{
    /**
     * Seed reference ocean vessels and baseline sailing schedules idempotently.
     */
    public function run(): void
    {
        $carriers = Carrier::pluck('id', 'code');
        $ports = Location::pluck('id', 'code');

        if ($carriers->isEmpty() || $ports->isEmpty()) {
            return;
        }

        $c1 = $carriers['CT-001'] ?? $carriers->first();
        $c2 = $carriers['CT-002'] ?? $c1;
        $c3 = $carriers['CT-003'] ?? $c1;
        $c4 = $carriers['MAR-SAMUDERA'] ?? $c1;
        $c5 = $carriers['MAR-STRAIT'] ?? $c1;

        $vessels = [
            ['imo_number' => 'IMO9841201', 'mmsi' => '525019101', 'call_sign' => 'YBCT1', 'name' => 'MV Nusantara Jaya', 'vessel_type' => 'CONTAINER_SHIP', 'flag_country' => 'Indonesia', 'flag_code' => 'ID', 'carrier_id' => $c1, 'capacity_teu' => 2800, 'deadweight_tonnage' => 36500, 'service_speed_knots' => 18.5, 'operational_status' => 'AT_SEA'],
            ['imo_number' => 'IMO9841202', 'mmsi' => '525019102', 'call_sign' => 'YBCT2', 'name' => 'MV Tanjung Priok Star', 'vessel_type' => 'CONTAINER_SHIP', 'flag_country' => 'Indonesia', 'flag_code' => 'ID', 'carrier_id' => $c4, 'capacity_teu' => 3400, 'deadweight_tonnage' => 42800, 'service_speed_knots' => 19.2, 'operational_status' => 'AT_SEA'],
            ['imo_number' => 'IMO9841203', 'mmsi' => '525019103', 'call_sign' => 'YBCT3', 'name' => 'KM Selat Sunda Feeder', 'vessel_type' => 'FEEDER', 'flag_country' => 'Indonesia', 'flag_code' => 'ID', 'carrier_id' => $c2, 'capacity_teu' => 1150, 'deadweight_tonnage' => 15200, 'service_speed_knots' => 15.8, 'operational_status' => 'IN_PORT'],
            ['imo_number' => 'IMO9841204', 'mmsi' => '525019104', 'call_sign' => 'YBCT4', 'name' => 'MV Makassar Timur', 'vessel_type' => 'CONTAINER_SHIP', 'flag_country' => 'Indonesia', 'flag_code' => 'ID', 'carrier_id' => $c2, 'capacity_teu' => 2100, 'deadweight_tonnage' => 27400, 'service_speed_knots' => 17.5, 'operational_status' => 'AT_SEA'],
            ['imo_number' => 'IMO9841205', 'mmsi' => '525019105', 'call_sign' => 'YBCT5', 'name' => 'MV Belawan Express', 'vessel_type' => 'CONTAINER_SHIP', 'flag_country' => 'Indonesia', 'flag_code' => 'ID', 'carrier_id' => $c3, 'capacity_teu' => 1900, 'deadweight_tonnage' => 24600, 'service_speed_knots' => 17.0, 'operational_status' => 'ACTIVE'],
            ['imo_number' => 'IMO9841206', 'mmsi' => '525019106', 'call_sign' => 'YBCT6', 'name' => 'KM Maluku Pioneer', 'vessel_type' => 'RORO', 'flag_country' => 'Indonesia', 'flag_code' => 'ID', 'carrier_id' => $c4, 'capacity_teu' => 950, 'deadweight_tonnage' => 12900, 'service_speed_knots' => 16.2, 'operational_status' => 'IN_PORT'],
            ['imo_number' => 'IMO9841207', 'mmsi' => '566019201', 'call_sign' => '9VST7', 'name' => 'MV Malacca Strait Horizon', 'vessel_type' => 'CONTAINER_SHIP', 'flag_country' => 'Singapore', 'flag_code' => 'SG', 'carrier_id' => $c5, 'capacity_teu' => 6400, 'deadweight_tonnage' => 76000, 'service_speed_knots' => 21.0, 'operational_status' => 'AT_SEA'],
            ['imo_number' => 'IMO9841208', 'mmsi' => '566019202', 'call_sign' => '9VST8', 'name' => 'MV Pacific Archipelago', 'vessel_type' => 'BULK_CARRIER', 'flag_country' => 'Singapore', 'flag_code' => 'SG', 'carrier_id' => $c5, 'capacity_teu' => 4200, 'deadweight_tonnage' => 58400, 'service_speed_knots' => 18.0, 'operational_status' => 'AT_SEA'],
        ];

        $vesselMap = [];
        foreach ($vessels as $row) {
            $v = Vessel::updateOrCreate(['imo_number' => $row['imo_number']], [...$row, 'is_active' => true]);
            $vesselMap[$row['imo_number']] = $v;
        }

        $now = now();
        $voyageDefs = [
            [
                'voyage_number' => 'VOY-2026-IDW01',
                'vessel' => $vesselMap['IMO9841201'],
                'carrier_id' => $c1,
                'origin' => $ports['JKT-HUB'] ?? $ports->first(),
                'transit' => [$ports['SMG-HUB'] ?? null, $ports['SBY-PORT'] ?? null],
                'destination' => $ports['MKS-PORT'] ?? $ports->first(),
                'service_lane' => 'Java-Sulawesi Pendulum Loop',
                'dep' => $now->copy()->subDays(2),
                'arr' => $now->copy()->addDays(2),
                'status' => 'UNDERWAY',
            ],
            [
                'voyage_number' => 'VOY-2026-IDW02',
                'vessel' => $vesselMap['IMO9841205'],
                'carrier_id' => $c3,
                'origin' => $ports['MDN-HUB'] ?? $ports->first(),
                'transit' => [$ports['BTM-PORT'] ?? null],
                'destination' => $ports['JKT-HUB'] ?? $ports->first(),
                'service_lane' => 'Malacca-Java Express Corridor',
                'dep' => $now->copy()->subDays(1),
                'arr' => $now->copy()->addDays(3),
                'status' => 'UNDERWAY',
            ],
            [
                'voyage_number' => 'VOY-2026-IDE03',
                'vessel' => $vesselMap['IMO9841204'],
                'carrier_id' => $c2,
                'origin' => $ports['SBY-PORT'] ?? $ports->first(),
                'transit' => [$ports['BPN-HUB'] ?? null, $ports['MKS-PORT'] ?? null],
                'destination' => $ports['BTG-PORT'] ?? ($ports['JYP-PORT'] ?? $ports->first()),
                'service_lane' => 'Eastern Indonesia Deep-Sea Loop',
                'dep' => $now->copy()->subHours(18),
                'arr' => $now->copy()->addDays(4),
                'status' => 'DELAYED',
            ],
            [
                'voyage_number' => 'VOY-2026-IDP04',
                'vessel' => $vesselMap['IMO9841206'],
                'carrier_id' => $c4,
                'origin' => $ports['MKS-PORT'] ?? $ports->first(),
                'transit' => [$ports['SOQ-PORT'] ?? null],
                'destination' => $ports['JYP-PORT'] ?? $ports->first(),
                'service_lane' => 'Papua Tol Laut Feeder',
                'dep' => $now->copy()->addDay(),
                'arr' => $now->copy()->addDays(6),
                'status' => 'BOARDING_CARGO',
            ],
            [
                'voyage_number' => 'VOY-2026-INT05',
                'vessel' => $vesselMap['IMO9841207'],
                'carrier_id' => $c5,
                'origin' => $ports['JKT-HUB'] ?? $ports->first(),
                'transit' => [$ports['SG-SIN'] ?? null],
                'destination' => $ports['CN-SHA'] ?? ($ports['SG-SIN'] ?? $ports->first()),
                'service_lane' => 'SE Asia - East Asia Trunk Line',
                'dep' => $now->copy()->subDays(3),
                'arr' => $now->copy()->addDays(5),
                'status' => 'UNDERWAY',
            ],
            [
                'voyage_number' => 'VOY-2026-INT06',
                'vessel' => $vesselMap['IMO9841208'],
                'carrier_id' => $c5,
                'origin' => $ports['SBY-PORT'] ?? $ports->first(),
                'transit' => [$ports['SG-SIN'] ?? null, $ports['AE-DXB'] ?? null],
                'destination' => $ports['NL-RTM'] ?? ($ports['AU-SYD'] ?? $ports->first()),
                'service_lane' => 'Indonesia - Europe Maritime Silk Corridor',
                'dep' => $now->copy()->addDays(2),
                'arr' => $now->copy()->addDays(21),
                'status' => 'SCHEDULED',
            ],
        ];

        foreach ($voyageDefs as $def) {
            if ($def['origin'] === $def['destination']) {
                continue;
            }

            $voyage = Voyage::updateOrCreate(
                ['voyage_number' => $def['voyage_number']],
                [
                    'vessel_id' => $def['vessel']->id,
                    'carrier_id' => $def['carrier_id'],
                    'origin_port_id' => $def['origin'],
                    'destination_port_id' => $def['destination'],
                    'service_lane' => $def['service_lane'],
                    'scheduled_departure_at' => $def['dep'],
                    'scheduled_arrival_at' => $def['arr'],
                    'estimated_arrival_at' => $def['status'] === 'DELAYED' ? $def['arr']->copy()->addHours(14) : $def['arr'],
                    'actual_departure_at' => in_array($def['status'], ['UNDERWAY', 'DELAYED', 'ARRIVED', 'COMPLETED'], true) ? $def['dep']->copy()->addHours($def['status'] === 'DELAYED' ? 3 : 0) : null,
                    'status' => $def['status'],
                ]
            );

            if ($voyage->stops()->count() === 0) {
                VoyageStop::create([
                    'voyage_id' => $voyage->id,
                    'port_id' => $voyage->origin_port_id,
                    'stop_order' => 1,
                    'stop_type' => 'ORIGIN',
                    'scheduled_departure_at' => $voyage->scheduled_departure_at,
                    'status' => $voyage->actual_departure_at ? 'DEPARTED' : 'PLANNED',
                ]);

                $order = 2;
                foreach (array_filter($def['transit']) as $stopPortId) {
                    if ($stopPortId === $voyage->origin_port_id || $stopPortId === $voyage->destination_port_id) {
                        continue;
                    }
                    VoyageStop::create([
                        'voyage_id' => $voyage->id,
                        'port_id' => $stopPortId,
                        'stop_order' => $order++,
                        'stop_type' => 'TRANSIT',
                        'status' => 'PLANNED',
                    ]);
                }

                VoyageStop::create([
                    'voyage_id' => $voyage->id,
                    'port_id' => $voyage->destination_port_id,
                    'stop_order' => $order,
                    'stop_type' => 'DESTINATION',
                    'scheduled_arrival_at' => $voyage->scheduled_arrival_at,
                    'status' => 'PLANNED',
                ]);
            }
        }
    }
}
