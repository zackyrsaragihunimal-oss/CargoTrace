<?php

namespace App\Http\Controllers\Api;

use App\Events\AdminDashboardStatsUpdated;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\AdminDashboardStatsService;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\ShipmentDelayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TrackingApiController extends Controller
{
    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        $user = $request->user();

        if (! $user->can('view', $shipment)) {
            return response()->json(['message' => __('shipments.errors.forbidden')], 403);
        }

        $events = $shipment->trackingEvents()
            ->with('creator:id,name,role')
            ->orderBy('event_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'data' => $events,
        ]);
    }

    public function store(
        Request $request,
        Shipment $shipment,
        ShipmentDelayService $shipmentDelayService,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): JsonResponse {
        if (! $request->user()->can('updateTracking', $shipment)) {
            return response()->json(['message' => __('shipments.errors.forbidden')], 403);
        }

        $validated = $request->validate([
            'event_type' => [
                'required',
                'string',
                Rule::in(['BOOKING', 'PICKUP', 'DEPARTURE', 'ARRIVAL', 'DELIVERY', 'INSPECTION']),
            ],
            'event_at' => ['required', 'date'],
            'location_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $trackingEvent = DB::transaction(function () use (
            $validated,
            $request,
            $shipment,
            $shipmentDelayService,
            $auditLogService,
            $notificationService
        ) {
            $lockedShipment = Shipment::query()
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedShipment->loadMissing('destinationLocation');

            $currentStatus = $lockedShipment->current_status;
            $eventType = $validated['event_type'];
            $eventAt = Carbon::parse($validated['event_at']);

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
            $trackingLocation = mb_strtolower(trim($validated['location_name'] ?? ''));

            $destinationNames = $destination
                ? array_filter([
                    mb_strtolower(trim($destination->name ?? '')),
                    mb_strtolower(trim($destination->city ?? '')),
                ])
                : [];

            $isAtDestination = $trackingLocation !== ''
                && in_array($trackingLocation, $destinationNames, true);

            $resolvedStatus = match ($eventType) {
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
                        'activity' => $eventType,
                        'status' => $currentStatus,
                    ]),
                ]);
            }

            $trackingEvent = $lockedShipment->trackingEvents()->create([
                'created_by' => $request->user()->id,
                'event_type' => $eventType,
                'status' => $resolvedStatus,
                'event_at' => $eventAt,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'location_name' => $validated['location_name'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            $lockedShipment->current_status = $resolvedStatus;
            $lockedShipment->updated_by = $request->user()->id;

            if ($eventType === 'DEPARTURE' && ! $lockedShipment->actual_departure_at) {
                $lockedShipment->actual_departure_at = $eventAt;
            }

            if ($eventType === 'ARRIVAL' && $isAtDestination && ! $lockedShipment->actual_arrival_at) {
                $lockedShipment->actual_arrival_at = $eventAt;
            }

            if ($eventType === 'DEPARTURE') {
                $shipmentDelayService->handleDepartureDelay($lockedShipment, $trackingEvent);
            }

            $lockedShipment->save();

            if ($currentStatus !== $resolvedStatus) {
                $lockedShipment->loadMissing('customer');

                $notificationService->send(
                    $lockedShipment->customer,
                    $lockedShipment,
                    'SHIPMENT_STATUS',
                    'Status pengiriman diperbarui',
                    "Status pengiriman {$lockedShipment->shipment_number} berubah dari {$currentStatus} menjadi {$resolvedStatus}.",
                    [
                        'event_type' => $eventType,
                        'previous_status' => $currentStatus,
                        'current_status' => $resolvedStatus,
                    ]
                );
            }

            $auditLogService->record(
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
                    'event_type' => $eventType,
                    'shipment_status' => $resolvedStatus,
                    'event_at' => $eventAt->toDateTimeString(),
                    'location_name' => $validated['location_name'] ?? null,
                ]
            );

            return $trackingEvent;
        });

        AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());

        return response()->json([
            'message' => __('shipments.success.tracking_updated'),
            'data' => $trackingEvent,
            'shipment_status' => $shipment->fresh()->current_status,
        ], 201);
    }
}
