<?php

namespace App\Http\Controllers;

use App\Events\AdminDashboardStatsUpdated;
use App\Models\Shipment;
use App\Services\AdminDashboardStatsService;
use App\Services\AuditLogService;
use App\Services\ShipmentDelayService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TrackingEventController extends Controller
{
    /**
     * Simpan aktivitas tracking dan validasi perpindahan status shipment.
     */
    public function store(
        Request $request,
        Shipment $shipment,
        ShipmentDelayService $shipmentDelayService,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): RedirectResponse
    {
        abort_unless($request->user()->can('updateTracking', $shipment), 403, __('shipments.errors.forbidden'));

        $validated = $request->validate([
            'event_type' => [
                'required',
                'string',
                Rule::in([
                    'BOOKING',
                    'PICKUP',
                    'DEPARTURE',
                    'ARRIVAL',
                    'DELIVERY',
                    'INSPECTION',
                ]),
            ],
            'event_at' => ['required', 'date'],
            'location_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'event_type.required' => __('shipments.errors.event_required'),
            'event_type.in' => __('shipments.errors.event_invalid'),
            'event_at.required' => __('shipments.errors.event_time_required'),
            'event_at.date' => __('shipments.errors.event_time_invalid'),
        ]);

        DB::transaction(function () use (
            $validated,
            $request,
            $shipment,
            $shipmentDelayService,
            $auditLogService,
            $notificationService
        ): void {
            // Mengunci shipment agar dua pembaruan bersamaan tidak
            // menghasilkan perpindahan status yang tidak konsisten.
            $lockedShipment = Shipment::query()
                ->whereKey($shipment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedShipment->loadMissing('destinationLocation');

            $currentStatus = $lockedShipment->current_status;
            $eventType = $validated['event_type'];
            $eventAt = \Illuminate\Support\Carbon::parse($validated['event_at']);

            // Memastikan waktu aktivitas tidak mendahului riwayat terakhir.
            $lastEvent = $lockedShipment->trackingEvents()
                ->orderByDesc('event_at')
                ->orderByDesc('id')
                ->first();

            if ($lastEvent && $eventAt->lt($lastEvent->event_at)) {
                throw ValidationException::withMessages([
                    'event_at' => __('shipments.errors.event_time_order'),
                ]);
            }

            // Status akhir tidak boleh diperbarui melalui tracking biasa.
            if (in_array($currentStatus, ['DELIVERED', 'CANCELLED'], true)) {
                throw ValidationException::withMessages([
                    'event_type' => __('shipments.errors.terminal_status'),
                ]);
            }

            $destination = $lockedShipment->destinationLocation;
            $trackingLocation = mb_strtolower(trim(
                $validated['location_name'] ?? ''
            ));

            $destinationNames = $destination
                ? array_filter([
                    mb_strtolower(trim($destination->name ?? '')),
                    mb_strtolower(trim($destination->city ?? '')),
                ])
                : [];

            $isAtDestination = $trackingLocation !== ''
                && in_array($trackingLocation, $destinationNames, true);

            // Tentukan status berdasarkan status sebelumnya dan aktivitas.
            $resolvedStatus = match ($eventType) {
                'BOOKING' => $currentStatus === 'CREATED'
                    ? 'BOOKED'
                    : null,

                'PICKUP' => $currentStatus === 'BOOKED'
                    ? 'PICKED_UP'
                    : null,

                'DEPARTURE' => $currentStatus === 'PICKED_UP'
                    ? 'IN_TRANSIT'
                    : null,

                'ARRIVAL' => $currentStatus === 'IN_TRANSIT'
                    ? ($isAtDestination ? 'ARRIVED' : 'IN_TRANSIT')
                    : null,

                'DELIVERY' => $currentStatus === 'ARRIVED'
                    ? 'DELIVERED'
                    : null,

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

            // Simpan riwayat tracking.
            $trackingEvent = $lockedShipment->trackingEvents()->create([
                'created_by' => $request->user()->id,
                'event_type' => $eventType,
                'status' => $resolvedStatus,
                'event_at' => $eventAt,
                'location_name' => $validated['location_name'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            $lockedShipment->current_status = $resolvedStatus;
            $lockedShipment->updated_by = $request->user()->id;

            // Keberangkatan aktual dicatat ketika cargo benar-benar berangkat.
            if (
                $eventType === 'DEPARTURE'
                && ! $lockedShipment->actual_departure_at
            ) {
                $lockedShipment->actual_departure_at = $eventAt;
            }

            // Kedatangan aktual dicatat ketika cargo tiba di tujuan.
            if (
                $eventType === 'ARRIVAL'
                && $isAtDestination
                && ! $lockedShipment->actual_arrival_at
            ) {
                $lockedShipment->actual_arrival_at = $eventAt;
            }

            // Hitung ulang ETA dan deteksi keterlambatan keberangkatan.
            if ($eventType === 'DEPARTURE') {
                $shipmentDelayService->handleDepartureDelay(
                    $lockedShipment,
                    $trackingEvent
                );
            }

            $lockedShipment->save();

            // Beri tahu customer jika status shipment berubah.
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

            // Catat aktivitas tracking dan perubahan status.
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
        });

        AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', __('shipments.success.tracking_updated'));
    }
}
