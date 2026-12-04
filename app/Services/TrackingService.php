<?php

namespace App\Services;

use App\Events\AdminDashboardStatsUpdated;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    /**
     * Canonical tracking event types plus supported maritime milestones.
     *
     * @var array<int, string>
     */
    public const ALLOWED_EVENT_TYPES = [
        'BOOKING',
        'BOOKING_CONFIRMED',
        'PICKUP',
        'CARGO_RECEIVED',
        'LOADING',
        'DEPARTURE',
        'VESSEL_DEPARTED',
        'IN_TRANSIT',
        'ARRIVAL',
        'PORT_ARRIVAL',
        'UNLOADING',
        'CUSTOMS_INSPECTION',
        'CARGO_RELEASED',
        'DELIVERY',
        'DELIVERED',
        'INSPECTION',
    ];

    public function __construct(
        private ShipmentDelayService $shipmentDelayService,
        private AuditLogService $auditLogService,
        private NotificationService $notificationService,
        private AdminDashboardStatsService $adminDashboardStatsService
    ) {
    }

    /**
     * Record a tracking event inside a pessimistic lock and enforce strict shipment lifecycle rules.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordEvent(Request $request, Shipment $shipment, User $actor, array $data): TrackingEvent
    {
        $trackingEvent = DB::transaction(function () use ($request, $shipment, $actor, $data): TrackingEvent {
            $lockedShipment = Shipment::query()
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedShipment->loadMissing('destinationLocation');

            $currentStatus = $lockedShipment->current_status;
            $rawEventType = strtoupper(trim((string) $data['event_type']));
            $canonicalType = $this->normalizeCanonicalEvent($rawEventType);
            $milestoneCode = $data['milestone_code'] ?? ($rawEventType !== $canonicalType ? $rawEventType : $this->defaultMilestone($canonicalType));
            $eventAt = Carbon::parse($data['event_at']);

            $lastEvent = $lockedShipment->trackingEvents()
                ->orderByDesc('event_at')
                ->orderByDesc('id')
                ->first();

            if ($lastEvent && $eventAt->lt($lastEvent->event_at)) {
                throw ValidationException::withMessages([
                    'event_at' => __('shipments.errors.event_time_order'),
                ]);
            }

            if (in_array($currentStatus, ['DELIVERED', 'CANCELLED'], true)) {
                throw ValidationException::withMessages([
                    'event_type' => __('shipments.errors.terminal_status'),
                ]);
            }

            $destination = $lockedShipment->destinationLocation;
            $trackingLocation = mb_strtolower(trim((string) ($data['location_name'] ?? '')));

            $destinationNames = $destination
                ? array_filter([
                    mb_strtolower(trim($destination->name ?? '')),
                    mb_strtolower(trim($destination->city ?? '')),
                    mb_strtolower(trim($destination->unlocode ?? '')),
                ])
                : [];

            $isAtDestination = $trackingLocation !== ''
                && in_array($trackingLocation, $destinationNames, true);

            $resolvedStatus = match ($canonicalType) {
                'BOOKING' => $currentStatus === 'CREATED' ? 'BOOKED' : null,
                'PICKUP' => $currentStatus === 'BOOKED' ? 'PICKED_UP' : null,
                'DEPARTURE' => $currentStatus === 'PICKED_UP' ? 'IN_TRANSIT' : null,
                'ARRIVAL' => $currentStatus === 'IN_TRANSIT'
                    ? ($isAtDestination ? 'ARRIVED' : 'IN_TRANSIT')
                    : null,
                'DELIVERY' => $currentStatus === 'ARRIVED' ? 'DELIVERED' : null,
                'INSPECTION' => $currentStatus,
                default => null,
            };

            if ($resolvedStatus === null) {
                throw ValidationException::withMessages([
                    'event_type' => __('shipments.errors.invalid_transition', [
                        'activity' => $rawEventType,
                        'status' => $currentStatus,
                    ]),
                ]);
            }

            $trackingEvent = $lockedShipment->trackingEvents()->create([
                'created_by' => $actor->id,
                'location_id' => $data['location_id'] ?? null,
                'voyage_id' => $data['voyage_id'] ?? $lockedShipment->voyage_id,
                'vessel_id' => $data['vessel_id'] ?? $lockedShipment->vessel_id,
                'container_id' => $data['container_id'] ?? null,
                'event_type' => $canonicalType,
                'milestone_code' => $milestoneCode,
                'status' => $resolvedStatus,
                'event_at' => $eventAt,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'location_name' => $data['location_name'] ?? null,
                'description' => $data['description'] ?? null,
            ]);

            $lockedShipment->current_status = $resolvedStatus;
            $lockedShipment->updated_by = $actor->id;

            if ($canonicalType === 'DEPARTURE' && ! $lockedShipment->actual_departure_at) {
                $lockedShipment->actual_departure_at = $eventAt;
            }

            if ($canonicalType === 'ARRIVAL' && $isAtDestination && ! $lockedShipment->actual_arrival_at) {
                $lockedShipment->actual_arrival_at = $eventAt;
            }

            if ($canonicalType === 'DEPARTURE') {
                $this->shipmentDelayService->handleDepartureDelay($lockedShipment, $trackingEvent);
            }

            $lockedShipment->save();

            if ($currentStatus !== $resolvedStatus) {
                $lockedShipment->loadMissing('customer');

                if ($lockedShipment->customer) {
                    $this->notificationService->send(
                        $lockedShipment->customer,
                        $lockedShipment,
                        'SHIPMENT_STATUS',
                        'Status pengiriman diperbarui',
                        "Status pengiriman {$lockedShipment->shipment_number} berubah dari {$currentStatus} menjadi {$resolvedStatus}.",
                        [
                            'event_type' => $canonicalType,
                            'milestone_code' => $milestoneCode,
                            'previous_status' => $currentStatus,
                            'current_status' => $resolvedStatus,
                        ]
                    );
                }
            }

            $this->auditLogService->record(
                $request,
                'TRACKING_EVENT_CREATED',
                'TrackingEvent',
                $trackingEvent->id,
                [
                    'shipment_id' => $lockedShipment->id,
                    'shipment_status' => $currentStatus,
                ],
                [
                    'shipment_id' => $lockedShipment->id,
                    'event_type' => $canonicalType,
                    'milestone_code' => $milestoneCode,
                    'shipment_status' => $resolvedStatus,
                    'event_at' => $eventAt->toDateTimeString(),
                    'location_name' => $data['location_name'] ?? null,
                ]
            );

            return $trackingEvent;
        });

        AdminDashboardStatsUpdated::dispatch($this->adminDashboardStatsService->getStats());

        return $trackingEvent;
    }

    private function normalizeCanonicalEvent(string $rawType): string
    {
        return match ($rawType) {
            'BOOKING', 'BOOKING_CONFIRMED' => 'BOOKING',
            'PICKUP', 'CARGO_RECEIVED', 'LOADING' => 'PICKUP',
            'DEPARTURE', 'VESSEL_DEPARTED' => 'DEPARTURE',
            'ARRIVAL', 'PORT_ARRIVAL', 'IN_TRANSIT' => 'ARRIVAL',
            'DELIVERY', 'DELIVERED' => 'DELIVERY',
            'INSPECTION', 'UNLOADING', 'CUSTOMS_INSPECTION', 'CARGO_RELEASED' => 'INSPECTION',
            default => $rawType,
        };
    }

    private function defaultMilestone(string $canonicalType): string
    {
        return match ($canonicalType) {
            'BOOKING' => 'BOOKING_CONFIRMED',
            'PICKUP' => 'LOADING',
            'DEPARTURE' => 'VESSEL_DEPARTED',
            'ARRIVAL' => 'PORT_ARRIVAL',
            'DELIVERY' => 'DELIVERED',
            'INSPECTION' => 'CUSTOMS_INSPECTION',
            default => $canonicalType,
        };
    }
}
