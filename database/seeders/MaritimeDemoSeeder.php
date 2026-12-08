<?php

namespace Database\Seeders;

use App\Models\Container;
use App\Models\Location;
use App\Models\Manifest;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Services\AisService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MaritimeDemoSeeder extends Seeder
{
    /**
     * Idempotently populate 50+ synthetic customers, 55 maritime bookings/shipments,
     * containers, manifests, voyages, tracking events, exceptions, notifications,
     * and mock AIS vessel positions without removing or altering existing real accounts.
     */
    public function run(AisService $aisService): void
    {
        $this->call([
            CarrierSeeder::class,
            LocationSeeder::class,
            MaritimeMasterSeeder::class,
        ]);

        $demoPasswordHash = Hash::make((string) (config('cargotrace.demo_password') ?: 'CargoTraceDemo#2026'));

        $admin = User::where('role', 'admin')->where('is_active', true)->first();
        if (! $admin) {
            $admin = new User([
                'name' => 'Demo Harbor Administrator',
                'email' => 'demo.admin@cargotrace-demo.test',
                'preferred_language' => 'id',
                'password' => $demoPasswordHash,
            ]);
            $admin->forceFill(['role' => 'admin', 'is_active' => true])->save();
        }

        $operator = User::where('role', 'operator')->where('is_active', true)->first();
        if (! $operator) {
            $operator = new User([
                'name' => 'Demo Marine Dispatcher',
                'email' => 'demo.operator@cargotrace-demo.test',
                'preferred_language' => 'id',
                'password' => $demoPasswordHash,
            ]);
            $operator->forceFill(['role' => 'operator', 'is_active' => true])->save();
        }

        // Create 50 synthetic maritime customers idempotently.
        $companyPrefixes = ['PT Samudera', 'CV Bahari', 'PT Pelayaran', 'PT Indo', 'CV Nusantara', 'PT Agro', 'PT Surya', 'CV Prima', 'PT Timur', 'PT Barat'];
        $companySectors = ['Trading', 'Perikanan', 'Tekstil', 'Elektronik', 'Energi', 'Pangan', 'Logam', 'Kimia', 'Manufaktur', 'Ekspor'];

        $customers = collect();
        for ($i = 1; $i <= 50; $i++) {
            $email = sprintf('customer.maritime%02d@cargotrace-demo.test', $i);
            $customer = User::where('email', $email)->first();

            if (! $customer) {
                $company = $companyPrefixes[($i - 1) % count($companyPrefixes)] . ' ' . $companySectors[intdiv($i - 1, 5) % count($companySectors)] . ' ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $customer = new User([
                    'name' => $company,
                    'email' => $email,
                    'phone' => '+62811000' . str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT),
                    'preferred_language' => $i % 3 === 0 ? 'en' : 'id',
                    'password' => $demoPasswordHash,
                ]);
                $customer->forceFill(['role' => 'customer', 'is_active' => true])->save();
            }

            $customers->push($customer);
        }

        $voyages = Voyage::with(['originPort', 'destinationPort', 'vessel', 'carrier'])->get();
        $seaPorts = Location::where('is_active', true)->where('is_sea_port', true)->get();

        if ($voyages->isEmpty() || $seaPorts->count() < 2) {
            return;
        }

        $cargoProfiles = [
            ['type' => 'Frozen Tuna & Seafood (Reefer)', 'mode' => 'FCL', 'size' => '40RF', 'reefer' => true, 'temp' => -18.5, 'hazmat' => false, 'hs' => '0303.42'],
            ['type' => 'Automotive Spare Parts', 'mode' => 'FCL', 'size' => '40HC', 'reefer' => false, 'temp' => null, 'hazmat' => false, 'hs' => '8708.99'],
            ['type' => 'Textile & Garment Bales', 'mode' => 'LCL', 'size' => '20GP', 'reefer' => false, 'temp' => null, 'hazmat' => false, 'hs' => '6204.62'],
            ['type' => 'Industrial Lithium Batteries', 'mode' => 'FCL', 'size' => '20GP', 'reefer' => false, 'temp' => null, 'hazmat' => true, 'hs' => '8507.60'],
            ['type' => 'Crude Palm Derivatives (Drums)', 'mode' => 'BULK', 'size' => '20GP', 'reefer' => false, 'temp' => null, 'hazmat' => false, 'hs' => '1511.90'],
            ['type' => 'Medical Laboratory Equipment', 'mode' => 'FCL', 'size' => '20RF', 'reefer' => true, 'temp' => 4.0, 'hazmat' => false, 'hs' => '9018.90'],
            ['type' => 'Coffee & Cocoa Export Sacks', 'mode' => 'FCL', 'size' => '40GP', 'reefer' => false, 'temp' => null, 'hazmat' => false, 'hs' => '0901.11'],
        ];

        $statuses = ['IN_TRANSIT', 'IN_TRANSIT', 'BOOKED', 'PICKED_UP', 'ARRIVED', 'DELIVERED', 'CREATED', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'];
        $incotermsList = ['FOB', 'CIF', 'CFR', 'EXW', 'DDP'];
        $exceptionCodes = ['PORT_CONGESTION', 'WEATHER_DELAY', 'CUSTOMS_HOLD', 'DOCUMENTATION_ISSUE', 'VESSEL_DELAY', 'EQUIPMENT_ISSUE'];

        $now = now();

        // Seed 55 synthetic maritime shipments spanning all 50 customers and active voyages.
        for ($n = 1; $n <= 55; $n++) {
            $shipmentNumber = sprintf('CT-MAR-2026-%03d', $n);
            $customer = $customers[($n - 1) % $customers->count()];
            $voyage = $voyages[($n - 1) % $voyages->count()];
            $profile = $cargoProfiles[($n - 1) % count($cargoProfiles)];
            $status = $statuses[($n - 1) % count($statuses)];

            $originPort = $voyage->originPort ?? $seaPorts[0];
            $destPort = $voyage->destinationPort ?? $seaPorts[1];
            if ($originPort->id === $destPort->id) {
                $destPort = $seaPorts->firstWhere('id', '!=', $originPort->id) ?? $seaPorts[1];
            }

            $depBase = $now->copy()->subDays(($n % 7) + 1)->addHours($n % 12);
            $arrBase = $depBase->copy()->addDays(($n % 5) + 3);
            $isDelayed = $status === 'IN_TRANSIT' && ($n % 3 === 0);

            $shipment = Shipment::firstOrCreate(
                ['shipment_number' => $shipmentNumber],
                [
                    'booking_reference' => sprintf('BK-MAR-26-%03d', $n),
                    'bill_of_lading_number' => sprintf('BL-CTM-%05d', 10000 + $n),
                    'customer_id' => $customer->id,
                    'operator_id' => $operator->id,
                    'carrier_id' => $voyage->carrier_id,
                    'voyage_id' => $voyage->id,
                    'vessel_id' => $voyage->vessel_id,
                    'origin_location_id' => $originPort->id,
                    'destination_location_id' => $destPort->id,
                    'cargo_type' => $profile['type'],
                    'incoterms' => $incotermsList[$n % count($incotermsList)],
                    'shipping_mode' => $profile['mode'],
                    'container_count' => $n % 2 === 0 ? 2 : 1,
                    'total_weight_kg' => 8500 + ($n * 185),
                    'total_volume_m3' => 28 + ($n % 35),
                    'expected_departure_at' => $depBase,
                    'expected_arrival_at' => $arrBase,
                    'estimated_arrival_at' => $isDelayed ? $arrBase->copy()->addHours(14) : $arrBase,
                    'actual_departure_at' => in_array($status, ['IN_TRANSIT', 'ARRIVED', 'DELIVERED'], true) ? $depBase->copy()->addHours($isDelayed ? 3 : 0) : null,
                    'actual_arrival_at' => in_array($status, ['ARRIVED', 'DELIVERED'], true) ? $arrBase : null,
                    'current_status' => $status,
                    'created_by' => $admin->id,
                    'updated_by' => $operator->id,
                ]
            );

            // Create 1-2 containers per shipment.
            if ($shipment->containers()->count() === 0) {
                $qtyContainers = $n % 2 === 0 ? 2 : 1;
                for ($c = 1; $c <= $qtyContainers; $c++) {
                    $containerNumber = sprintf('CTMU%03d%04d', $n, $c * 137);
                    Container::firstOrCreate(
                        ['container_number' => $containerNumber],
                        [
                            'shipment_id' => $shipment->id,
                            'voyage_id' => $voyage->id,
                            'size_type' => $profile['size'],
                            'seal_number' => sprintf('SL-%02d-%04d', $n, 5000 + $c),
                            'tare_weight_kg' => str_starts_with($profile['size'], '40') ? 3850 : 2250,
                            'max_payload_kg' => 26680,
                            'cargo_weight_kg' => round(($shipment->total_weight_kg ?? 10000) / $qtyContainers, 2),
                            'volume_cbm' => round(($shipment->total_volume_m3 ?? 30) / $qtyContainers, 3),
                            'temperature_c' => $profile['temp'],
                            'is_reefer' => $profile['reefer'],
                            'is_hazmat' => $profile['hazmat'],
                            'status' => match ($status) {
                                'CREATED' => 'EMPTY',
                                'BOOKED' => 'STUFFED',
                                'PICKED_UP' => 'LOADED',
                                'IN_TRANSIT' => 'IN_TRANSIT',
                                'ARRIVED' => 'DISCHARGED',
                                'DELIVERED' => 'DELIVERED',
                                default => 'STUFFED',
                            },
                        ]
                    );
                }
            }

            // Create Cargo Manifest + ShipmentItem.
            if ($shipment->manifests()->count() === 0) {
                $manifest = Manifest::firstOrCreate(
                    ['manifest_number' => sprintf('MNF-2026-%04d', $n)],
                    [
                        'shipment_id' => $shipment->id,
                        'voyage_id' => $voyage->id,
                        'bill_of_lading_number' => $shipment->bill_of_lading_number,
                        'shipper_name' => $customer->name,
                        'consignee_name' => 'PT Mitra Pelabuhan ' . $destPort->city,
                        'notify_party' => 'Customs Broker ' . $destPort->city,
                        'customs_status' => in_array($status, ['ARRIVED', 'DELIVERED'], true) ? 'CLEARED' : ($n % 6 === 0 ? 'HOLD' : 'SUBMITTED'),
                        'total_packages' => 20 + ($n % 80),
                        'gross_weight_kg' => $shipment->total_weight_kg,
                        'total_volume_cbm' => $shipment->total_volume_m3,
                        'issued_at' => $depBase,
                        'created_by' => $operator->id,
                    ]
                );

                if ($shipment->items()->count() === 0) {
                    $firstContainer = $shipment->containers()->first();
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'container_id' => $firstContainer?->id,
                        'manifest_id' => $manifest->id,
                        'item_name' => $profile['type'],
                        'hs_code' => $profile['hs'],
                        'description' => 'Ocean freight cargo under ' . $shipment->bill_of_lading_number,
                        'quantity' => $manifest->total_packages,
                        'package_type' => $profile['mode'] === 'BULK' ? 'DRUMS' : 'PALLETS',
                        'unit_weight_kg' => round(($shipment->total_weight_kg ?? 1000) / max(1, $manifest->total_packages), 3),
                        'unit_volume_m3' => round(($shipment->total_volume_m3 ?? 10) / max(1, $manifest->total_packages), 3),
                    ]);
                }
            }

            // Create realistic chronological TrackingEvents up to the current status.
            if ($shipment->trackingEvents()->count() === 0) {
                $this->seedEventsForShipment($shipment, $originPort, $destPort, $operator->id, $depBase, $arrBase);
            }

            // Create Maritime Exceptions on subset of shipments.
            if (($isDelayed || $n % 4 === 0) && $shipment->exceptions()->count() === 0) {
                $exCode = $isDelayed ? 'DEPARTURE_DELAY' : $exceptionCodes[$n % count($exceptionCodes)];
                $isResolved = in_array($status, ['ARRIVED', 'DELIVERED'], true);
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'reported_by' => $operator->id,
                    'assigned_to' => $operator->id,
                    'exception_code' => $exCode,
                    'title' => str_replace('_', ' ', $exCode) . ' at ' . $originPort->city,
                    'description' => 'Synthetic maritime operational notice for vessel ' . ($voyage->vessel?->name ?? 'Carrier'),
                    'severity' => $isDelayed ? 'MEDIUM' : ($n % 8 === 0 ? 'HIGH' : 'LOW'),
                    'status' => $isResolved ? 'RESOLVED' : ($n % 2 === 0 ? 'IN_PROGRESS' : 'OPEN'),
                    'detected_at' => $depBase->copy()->addHours(2),
                    'resolved_at' => $isResolved ? $arrBase : null,
                    'resolution_notes' => $isResolved ? 'Port clearance and berth window reconciled.' : null,
                ]);
            }

            if ($n <= 15 && $customer->notifications()->where('shipment_id', $shipment->id)->count() === 0) {
                Notification::create([
                    'user_id' => $customer->id,
                    'shipment_id' => $shipment->id,
                    'type' => 'SHIPMENT_CREATED',
                    'title' => $customer->preferred_language === 'en' ? 'Maritime booking registered' : 'Booking pengiriman laut terdaftar',
                    'message' => "Booking {$shipment->shipment_number} ({$originPort->city} -> {$destPort->city}) has been registered.",
                ]);
            }
        }

        // Seed initial MOCK_AIS snapshots for all demo vessels without making external HTTP calls.
        foreach (Vessel::where('is_active', true)->get() as $vessel) {
            $activeVoyage = $vessel->voyages()->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])->first();
            $aisService->getVesselStatus($vessel, $activeVoyage, false);
        }
    }

    private function seedEventsForShipment(
        Shipment $shipment,
        Location $originPort,
        Location $destPort,
        int $operatorId,
        \Illuminate\Support\Carbon $depBase,
        \Illuminate\Support\Carbon $arrBase
    ): void {
        $sequence = [
            ['event_type' => 'BOOKING', 'milestone' => 'BOOKING_CONFIRMED', 'status' => 'BOOKED', 'at' => $depBase->copy()->subHours(18), 'loc' => $originPort],
            ['event_type' => 'PICKUP', 'milestone' => 'LOADING', 'status' => 'PICKED_UP', 'at' => $depBase->copy()->subHours(6), 'loc' => $originPort],
            ['event_type' => 'DEPARTURE', 'milestone' => 'VESSEL_DEPARTED', 'status' => 'IN_TRANSIT', 'at' => $shipment->actual_departure_at ?? $depBase, 'loc' => $originPort],
            ['event_type' => 'ARRIVAL', 'milestone' => 'PORT_ARRIVAL', 'status' => 'ARRIVED', 'at' => $arrBase, 'loc' => $destPort],
            ['event_type' => 'DELIVERY', 'milestone' => 'DELIVERED', 'status' => 'DELIVERED', 'at' => $arrBase->copy()->addHours(6), 'loc' => $destPort],
        ];

        $maxStep = match ($shipment->current_status) {
            'CREATED' => 0,
            'BOOKED' => 1,
            'PICKED_UP' => 2,
            'IN_TRANSIT' => 3,
            'ARRIVED' => 4,
            'DELIVERED' => 5,
            default => 1,
        };

        for ($idx = 0; $idx < $maxStep; $idx++) {
            $step = $sequence[$idx];
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'voyage_id' => $shipment->voyage_id,
                'vessel_id' => $shipment->vessel_id,
                'location_id' => $step['loc']->id,
                'created_by' => $operatorId,
                'event_type' => $step['event_type'],
                'milestone_code' => $step['milestone'],
                'status' => $step['status'],
                'event_at' => $step['at'],
                'latitude' => $step['loc']->latitude,
                'longitude' => $step['loc']->longitude,
                'location_name' => $step['loc']->city,
                'description' => __('maritime.milestones.' . $step['milestone'], [], 'en') . ' — ' . $step['loc']->name,
            ]);
        }
    }
}
