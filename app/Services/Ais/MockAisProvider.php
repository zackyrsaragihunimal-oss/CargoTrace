<?php

namespace App\Services\Ais;

use App\Models\Vessel;
use App\Models\Voyage;
use Illuminate\Support\Carbon;

class MockAisProvider implements AisProviderInterface
{
    public function providerName(): string
    {
        return 'MOCK_AIS';
    }

    /**
     * Generate a deterministic test-mode vessel coordinate along the active voyage sea corridor
     * or port coordinates without overriding official shipment booking status.
     *
     * @return array<string, mixed>|null
     */
    public function fetchPosition(Vessel $vessel, ?Voyage $activeVoyage = null): ?array
    {
        $voyage = $activeVoyage ?? $vessel->voyages()
            ->with(['originPort', 'destinationPort'])
            ->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])
            ->latest('scheduled_departure_at')
            ->first();

        if (! $voyage || ! $voyage->originPort || ! $voyage->destinationPort) {
            return null;
        }

        $originLat = $voyage->originPort->latitude;
        $originLng = $voyage->originPort->longitude;
        $destLat = $voyage->destinationPort->latitude;
        $destLng = $voyage->destinationPort->longitude;

        if (! is_numeric($originLat) || ! is_numeric($originLng) || ! is_numeric($destLat) || ! is_numeric($destLng)) {
            return null;
        }

        $progress = $this->estimateTimeProgress($voyage);

        $lat = round(((float) $originLat) + (((float) $destLat - (float) $originLat) * $progress), 6);
        $lng = round(((float) $originLng) + (((float) $destLng - (float) $originLng) * $progress), 6);

        $dLng = deg2rad((float) $destLng - (float) $originLng);
        $lat1 = deg2rad((float) $originLat);
        $lat2 = deg2rad((float) $destLat);
        $y = sin($dLng) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLng);
        $bearing = (rad2deg(atan2($y, $x)) + 360) % 360;

        $isUnderway = in_array($voyage->status, ['UNDERWAY', 'DELAYED'], true);

        return [
            'vessel_id' => $vessel->id,
            'voyage_id' => $voyage->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_knots' => $isUnderway ? (float) ($vessel->service_speed_knots ?? 16.5) : 0.2,
            'course_deg' => (float) $bearing,
            'heading_deg' => (int) round($bearing),
            'nav_status' => $isUnderway ? 'Under way using engine (Mock/Demo)' : 'Moored in Port (Mock/Demo)',
            'source_provider' => 'MOCK_AIS',
            'is_mock' => true,
            'observed_at' => Carbon::now()->subMinutes(5),
            'raw_payload' => [
                'mode' => 'MOCK_DEMO',
                'imo_number' => $vessel->imo_number,
                'mmsi' => $vessel->mmsi,
                'voyage_number' => $voyage->voyage_number,
                'progress_ratio' => $progress,
            ],
        ];
    }

    private function estimateTimeProgress(Voyage $voyage): float
    {
        if (in_array($voyage->status, ['ARRIVED', 'COMPLETED'], true)) {
            return 1.0;
        }

        if (in_array($voyage->status, ['SCHEDULED', 'BOARDING_CARGO'], true)) {
            return 0.0;
        }

        $start = $voyage->actual_departure_at ?? $voyage->scheduled_departure_at;
        $end = $voyage->estimated_arrival_at ?? $voyage->scheduled_arrival_at;

        if (! $start || ! $end || ! $end->gt($start)) {
            return 0.5;
        }

        $totalSeconds = max(1, $start->diffInSeconds($end));
        $elapsed = $start->isFuture() ? 0 : $start->diffInSeconds(now());

        return max(0.08, min(0.92, round($elapsed / $totalSeconds, 2)));
    }
}
