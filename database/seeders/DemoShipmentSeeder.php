<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoShipmentSeeder extends Seeder
{
    /**
     * Menambahkan data demonstrasi pengiriman lintas Indonesia secara idempoten.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $operator = User::where('role', 'operator')->first();
        $customerUdin = User::where('email', 'udin12@gmail.com')->first()
            ?? User::where('role', 'customer')->first();
        $customerZacky = User::where('email', 'zackyrsaragih@gmail.com')->first()
            ?? $customerUdin;

        if (! $customerUdin) {
            return;
        }

        $carrier1 = Carrier::where('code', 'CT-001')->first() ?? Carrier::first();
        $carrier2 = Carrier::where('code', 'CT-002')->first() ?? $carrier1;
        $carrier3 = Carrier::where('code', 'CT-003')->first() ?? $carrier1;

        $jkt = Location::where('code', 'JKT-HUB')->first() ?? Location::first();
        $sby = Location::where('code', 'SBY-PORT')->first() ?? $jkt;
        $mdn = Location::where('code', 'MDN-HUB')->first() ?? $jkt;
        $mks = Location::where('code', 'MKS-PORT')->first() ?? $sby;
        $bpn = Location::where('code', 'BPN-HUB')->first() ?? $sby;
        $smg = Location::where('code', 'SMG-HUB')->first() ?? $jkt;
        $dps = Location::where('code', 'DPS-HUB')->first() ?? $sby;
        $sin = Location::where('code', 'SG-SIN')->first();
        $sha = Location::where('code', 'CN-SHA')->first();
        $tyo = Location::where('code', 'JP-TYO')->first();
        $dxb = Location::where('code', 'AE-DXB')->first();
        $rtm = Location::where('code', 'NL-RTM')->first();

        if (! $carrier1 || ! $jkt || ! $sby) {
            return;
        }

        $now = now();

        // 1. Jakarta -> Makassar (IN_TRANSIT via Surabaya, dengan DEPARTURE_DELAY)
        $s1 = Shipment::firstOrCreate(
            ['shipment_number' => 'CT-DEMO-2026-001'],
            [
                'customer_id' => $customerUdin->id,
                'carrier_id' => $carrier1->id,
                'origin_location_id' => $jkt->id,
                'destination_location_id' => $mks->id,
                'cargo_type' => 'Peralatan Medis & Farmasi',
                'total_weight_kg' => 420.500,
                'total_volume_m3' => 3.200,
                'expected_departure_at' => $now->copy()->subDays(2)->setTime(8, 0),
                'expected_arrival_at' => $now->copy()->addDays(1)->setTime(16, 0),
                'estimated_arrival_at' => $now->copy()->addDays(1)->setTime(18, 0),
                'actual_departure_at' => $now->copy()->subDays(2)->setTime(10, 0),
                'current_status' => 'IN_TRANSIT',
                'created_by' => $operator?->id ?? $admin?->id,
                'updated_by' => $operator?->id ?? $admin?->id,
            ]
        );

        if ($s1->items()->count() === 0) {
            ShipmentItem::create([
                'shipment_id' => $s1->id,
                'item_name' => 'Monitor Pasien Portabel',
                'description' => 'Kemasan anti-benturan bersegel',
                'quantity' => 12,
                'unit_weight_kg' => 18.5,
                'unit_volume_m3' => 0.15,
            ]);
            ShipmentItem::create([
                'shipment_id' => $s1->id,
                'item_name' => 'Kontainer Pendingin Vaksin',
                'description' => 'Suhu terjaga 2-8 C',
                'quantity' => 6,
                'unit_weight_kg' => 33.0,
                'unit_volume_m3' => 0.23,
            ]);
        }

        if ($s1->trackingEvents()->count() === 0) {
            $actorId = $operator?->id ?? $admin?->id;
            TrackingEvent::create([
                'shipment_id' => $s1->id,
                'location_id' => $jkt->id,
                'created_by' => $actorId,
                'event_type' => 'BOOKING',
                'status' => 'BOOKED',
                'event_at' => $now->copy()->subDays(2)->setTime(6, 30),
                'latitude' => $jkt->latitude,
                'longitude' => $jkt->longitude,
                'location_name' => 'Jakarta',
                'description' => 'Pemesanan kargo terkonfirmasi di Hub Tanjung Priok.',
            ]);
            TrackingEvent::create([
                'shipment_id' => $s1->id,
                'location_id' => $jkt->id,
                'created_by' => $actorId,
                'event_type' => 'PICKUP',
                'status' => 'PICKED_UP',
                'event_at' => $now->copy()->subDays(2)->setTime(7, 45),
                'latitude' => $jkt->latitude,
                'longitude' => $jkt->longitude,
                'location_name' => 'Jakarta',
                'description' => 'Muatan dijemput dan masuk area muat pelabuhan.',
            ]);
            $depEvent = TrackingEvent::create([
                'shipment_id' => $s1->id,
                'location_id' => $jkt->id,
                'created_by' => $actorId,
                'event_type' => 'DEPARTURE',
                'status' => 'IN_TRANSIT',
                'event_at' => $now->copy()->subDays(2)->setTime(10, 0),
                'latitude' => $jkt->latitude,
                'longitude' => $jkt->longitude,
                'location_name' => 'Jakarta',
                'description' => 'Kapal kargo berangkat menuju jalur timur Indonesia (terlambat 120 menit).',
            ]);
            TrackingEvent::create([
                'shipment_id' => $s1->id,
                'location_id' => $sby->id,
                'created_by' => $actorId,
                'event_type' => 'ARRIVAL',
                'status' => 'IN_TRANSIT',
                'event_at' => $now->copy()->subDay()->setTime(14, 15),
                'latitude' => $sby->latitude,
                'longitude' => $sby->longitude,
                'location_name' => 'Surabaya',
                'description' => 'Transit di Pelabuhan Tanjung Perak Surabaya untuk bongkar muat parsial.',
            ]);

            ShipmentException::firstOrCreate(
                [
                    'shipment_id' => $s1->id,
                    'exception_code' => 'DEPARTURE_DELAY',
                ],
                [
                    'tracking_event_id' => $depEvent->id,
                    'reported_by' => $actorId,
                    'assigned_to' => $operator?->id,
                    'title' => 'Keterlambatan Keberangkatan',
                    'description' => 'Keberangkatan terlambat 120 menit dari jadwal karena antrean sandar.',
                    'severity' => 'MEDIUM',
                    'status' => 'IN_PROGRESS',
                    'detected_at' => $now->copy()->subDays(2)->setTime(10, 0),
                ]
            );
        }

        // 2. Medan -> Jakarta via Palembang (DELIVERED)
        $s2 = Shipment::firstOrCreate(
            ['shipment_number' => 'CT-DEMO-2026-002'],
            [
                'customer_id' => $customerUdin->id,
                'carrier_id' => $carrier2->id,
                'origin_location_id' => $mdn->id,
                'destination_location_id' => $jkt->id,
                'cargo_type' => 'Komponen Elektronik Industri',
                'total_weight_kg' => 280.000,
                'total_volume_m3' => 1.850,
                'expected_departure_at' => $now->copy()->subDays(5)->setTime(9, 0),
                'expected_arrival_at' => $now->copy()->subDays(2)->setTime(15, 0),
                'estimated_arrival_at' => $now->copy()->subDays(2)->setTime(15, 0),
                'actual_departure_at' => $now->copy()->subDays(5)->setTime(9, 0),
                'actual_arrival_at' => $now->copy()->subDays(2)->setTime(13, 30),
                'current_status' => 'DELIVERED',
                'created_by' => $admin?->id ?? $operator?->id,
                'updated_by' => $operator?->id ?? $admin?->id,
            ]
        );

        if ($s2->trackingEvents()->count() === 0) {
            $actorId = $operator?->id ?? $admin?->id;
            TrackingEvent::create([
                'shipment_id' => $s2->id,
                'location_id' => $mdn->id,
                'created_by' => $actorId,
                'event_type' => 'DEPARTURE',
                'status' => 'IN_TRANSIT',
                'event_at' => $now->copy()->subDays(5)->setTime(9, 0),
                'latitude' => $mdn->latitude,
                'longitude' => $mdn->longitude,
                'location_name' => 'Medan',
                'description' => 'Berangkat dari Hub Belawan Medan.',
            ]);
            TrackingEvent::create([
                'shipment_id' => $s2->id,
                'created_by' => $actorId,
                'event_type' => 'INSPECTION',
                'status' => 'IN_TRANSIT',
                'event_at' => $now->copy()->subDays(3)->setTime(11, 20),
                'location_name' => 'Palembang',
                'description' => 'Pemeriksaan segel kontainer di Hub Palembang dinyatakan aman.',
            ]);
            TrackingEvent::create([
                'shipment_id' => $s2->id,
                'location_id' => $jkt->id,
                'created_by' => $actorId,
                'event_type' => 'ARRIVAL',
                'status' => 'ARRIVED',
                'event_at' => $now->copy()->subDays(2)->setTime(13, 30),
                'latitude' => $jkt->latitude,
                'longitude' => $jkt->longitude,
                'location_name' => 'Jakarta',
                'description' => 'Tiba di Pelabuhan Tanjung Priok Jakarta.',
            ]);
            TrackingEvent::create([
                'shipment_id' => $s2->id,
                'location_id' => $jkt->id,
                'created_by' => $actorId,
                'event_type' => 'DELIVERY',
                'status' => 'DELIVERED',
                'event_at' => $now->copy()->subDays(2)->setTime(16, 10),
                'latitude' => $jkt->latitude,
                'longitude' => $jkt->longitude,
                'location_name' => 'Jakarta',
                'description' => 'Pengiriman diterima oleh penerima resmi.',
            ]);
        }

        // 3. Surabaya -> Balikpapan (ARRIVED, dengan custom exception HIGH)
        $s3 = Shipment::firstOrCreate(
            ['shipment_number' => 'CT-DEMO-2026-003'],
            [
                'customer_id' => $customerZacky->id,
                'carrier_id' => $carrier3->id,
                'origin_location_id' => $sby->id,
                'destination_location_id' => $bpn->id,
                'cargo_type' => 'Suku Cadang Alat Berat',
                'total_weight_kg' => 890.000,
                'total_volume_m3' => 5.400,
                'expected_departure_at' => $now->copy()->subDays(3)->setTime(7, 0),
                'expected_arrival_at' => $now->copy()->subDay()->setTime(18, 0),
                'estimated_arrival_at' => $now->copy()->subDay()->setTime(18, 0),
                'actual_departure_at' => $now->copy()->subDays(3)->setTime(7, 10),
                'actual_arrival_at' => $now->copy()->subHours(6),
                'current_status' => 'ARRIVED',
                'created_by' => $admin?->id,
                'updated_by' => $operator?->id ?? $admin?->id,
            ]
        );

        if ($s3->trackingEvents()->count() === 0) {
            $actorId = $operator?->id ?? $admin?->id;
            TrackingEvent::create([
                'shipment_id' => $s3->id,
                'location_id' => $sby->id,
                'created_by' => $actorId,
                'event_type' => 'DEPARTURE',
                'status' => 'IN_TRANSIT',
                'event_at' => $now->copy()->subDays(3)->setTime(7, 10),
                'latitude' => $sby->latitude,
                'longitude' => $sby->longitude,
                'location_name' => 'Surabaya',
                'description' => 'Berangkat dari Pelabuhan Tanjung Perak menuju Balikpapan.',
            ]);
            TrackingEvent::create([
                'shipment_id' => $s3->id,
                'location_id' => $bpn->id,
                'created_by' => $actorId,
                'event_type' => 'ARRIVAL',
                'status' => 'ARRIVED',
                'event_at' => $now->copy()->subHours(6),
                'latitude' => $bpn->latitude,
                'longitude' => $bpn->longitude,
                'location_name' => 'Balikpapan',
                'description' => 'Tiba di Terminal Kargo Kariangau Balikpapan.',
            ]);

            ShipmentException::firstOrCreate(
                [
                    'shipment_id' => $s3->id,
                    'exception_code' => 'DOCUMENTATION_ISSUE',
                ],
                [
                    'reported_by' => $operator?->id ?? $admin?->id,
                    'assigned_to' => $operator?->id,
                    'title' => 'Verifikasi Manifest Muatan Alat Berat',
                    'description' => 'Menunggu konfirmasi surat jalan tambahan sebelum pengantaran akhir.',
                    'severity' => 'HIGH',
                    'status' => 'OPEN',
                    'detected_at' => $now->copy()->subHours(4),
                ]
            );
        }

        // 4. Semarang -> Denpasar (BOOKED)
        Shipment::firstOrCreate(
            ['shipment_number' => 'CT-DEMO-2026-004'],
            [
                'customer_id' => $customerUdin->id,
                'carrier_id' => $carrier1->id,
                'origin_location_id' => $smg->id,
                'destination_location_id' => $dps->id,
                'cargo_type' => 'Produk Tekstil & Garmen',
                'total_weight_kg' => 165.000,
                'total_volume_m3' => 1.400,
                'expected_departure_at' => $now->copy()->addHours(12),
                'expected_arrival_at' => $now->copy()->addDays(2),
                'estimated_arrival_at' => $now->copy()->addDays(2),
                'current_status' => 'BOOKED',
                'created_by' => $operator?->id ?? $admin?->id,
                'updated_by' => $operator?->id ?? $admin?->id,
            ]
        );

        // 5. Global Route: Jakarta -> Rotterdam via Singapore & Dubai (IN_TRANSIT)
        if ($rtm && $sin && $dxb) {
            $s5 = Shipment::firstOrCreate(
                ['shipment_number' => 'CT-GLOBAL-2026-005'],
                [
                    'customer_id' => $customerUdin->id,
                    'carrier_id' => $carrier3->id,
                    'origin_location_id' => $jkt->id,
                    'destination_location_id' => $rtm->id,
                    'cargo_type' => 'Komoditas Ekspor & Kopi Nusantara',
                    'total_weight_kg' => 1450.000,
                    'total_volume_m3' => 12.500,
                    'expected_departure_at' => $now->copy()->subDays(6)->setTime(10, 0),
                    'expected_arrival_at' => $now->copy()->addDays(9)->setTime(14, 0),
                    'estimated_arrival_at' => $now->copy()->addDays(9)->setTime(14, 0),
                    'actual_departure_at' => $now->copy()->subDays(6)->setTime(10, 15),
                    'current_status' => 'IN_TRANSIT',
                    'created_by' => $admin?->id,
                    'updated_by' => $operator?->id ?? $admin?->id,
                ]
            );

            if ($s5->trackingEvents()->count() === 0) {
                $actorId = $operator?->id ?? $admin?->id;
                TrackingEvent::create([
                    'shipment_id' => $s5->id,
                    'location_id' => $jkt->id,
                    'created_by' => $actorId,
                    'event_type' => 'DEPARTURE',
                    'status' => 'IN_TRANSIT',
                    'event_at' => $now->copy()->subDays(6)->setTime(10, 15),
                    'latitude' => $jkt->latitude,
                    'longitude' => $jkt->longitude,
                    'location_name' => 'Jakarta',
                    'description' => 'Kapal kontainer berangkat dari Tanjung Priok menuju rute Eropa.',
                ]);
                TrackingEvent::create([
                    'shipment_id' => $s5->id,
                    'location_id' => $sin->id,
                    'created_by' => $actorId,
                    'event_type' => 'ARRIVAL',
                    'status' => 'IN_TRANSIT',
                    'event_at' => $now->copy()->subDays(4)->setTime(18, 0),
                    'latitude' => $sin->latitude,
                    'longitude' => $sin->longitude,
                    'location_name' => 'Singapore',
                    'description' => 'Transshipment kontainer di PSA Port of Singapore.',
                ]);
                TrackingEvent::create([
                    'shipment_id' => $s5->id,
                    'location_id' => $dxb->id,
                    'created_by' => $actorId,
                    'event_type' => 'ARRIVAL',
                    'status' => 'IN_TRANSIT',
                    'event_at' => $now->copy()->subDays(1)->setTime(9, 30),
                    'latitude' => $dxb->latitude,
                    'longitude' => $dxb->longitude,
                    'location_name' => 'Dubai',
                    'description' => 'Transit di Jebel Ali Port Dubai sebelum melanjutkan ke Rotterdam.',
                ]);
            }
        }

        // 6. Global Route: Surabaya -> Tokyo via Shanghai (IN_TRANSIT)
        if ($tyo && $sha) {
            $s6 = Shipment::firstOrCreate(
                ['shipment_number' => 'CT-GLOBAL-2026-006'],
                [
                    'customer_id' => $customerZacky->id,
                    'carrier_id' => $carrier2->id,
                    'origin_location_id' => $sby->id,
                    'destination_location_id' => $tyo->id,
                    'cargo_type' => 'Perangkat Otomasi & Elektronika',
                    'total_weight_kg' => 620.000,
                    'total_volume_m3' => 4.800,
                    'expected_departure_at' => $now->copy()->subDays(4)->setTime(8, 0),
                    'expected_arrival_at' => $now->copy()->addDays(3)->setTime(17, 0),
                    'estimated_arrival_at' => $now->copy()->addDays(3)->setTime(17, 0),
                    'actual_departure_at' => $now->copy()->subDays(4)->setTime(8, 5),
                    'current_status' => 'IN_TRANSIT',
                    'created_by' => $operator?->id ?? $admin?->id,
                    'updated_by' => $operator?->id ?? $admin?->id,
                ]
            );

            if ($s6->trackingEvents()->count() === 0) {
                $actorId = $operator?->id ?? $admin?->id;
                TrackingEvent::create([
                    'shipment_id' => $s6->id,
                    'location_id' => $sby->id,
                    'created_by' => $actorId,
                    'event_type' => 'DEPARTURE',
                    'status' => 'IN_TRANSIT',
                    'event_at' => $now->copy()->subDays(4)->setTime(8, 5),
                    'latitude' => $sby->latitude,
                    'longitude' => $sby->longitude,
                    'location_name' => 'Surabaya',
                    'description' => 'Berangkat dari Pelabuhan Tanjung Perak menuju Asia Timur.',
                ]);
                TrackingEvent::create([
                    'shipment_id' => $s6->id,
                    'location_id' => $sha->id,
                    'created_by' => $actorId,
                    'event_type' => 'ARRIVAL',
                    'status' => 'IN_TRANSIT',
                    'event_at' => $now->copy()->subDays(1)->setTime(15, 20),
                    'latitude' => $sha->latitude,
                    'longitude' => $sha->longitude,
                    'location_name' => 'Shanghai',
                    'description' => 'Transit di Port of Shanghai sebelum menuju Tokyo.',
                ]);
            }
        }

        Notification::firstOrCreate(
            [
                'user_id' => $customerUdin->id,
                'shipment_id' => $s1->id,
                'type' => 'DEPARTURE_DELAY',
            ],
            [
                'title' => 'Keterlambatan pengiriman terdeteksi',
                'message' => 'Keberangkatan shipment CT-DEMO-2026-001 terlambat 120 menit dari jadwal.',
                'data' => [
                    'shipment_number' => 'CT-DEMO-2026-001',
                    'exception_code' => 'DEPARTURE_DELAY',
                    'delay_minutes' => 120,
                ],
            ]
        );
    }
}
