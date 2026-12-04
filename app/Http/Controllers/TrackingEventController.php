<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrackingEventController extends Controller
{
    /**
     * Save a tracking event using unified maritime TrackingService lifecycle validation.
     */
    public function store(
        Request $request,
        Shipment $shipment,
        TrackingService $trackingService
    ): RedirectResponse {
        abort_unless($request->user()->can('updateTracking', $shipment), 403, __('shipments.errors.forbidden'));

        $validated = $request->validate([
            'event_type' => [
                'required',
                'string',
                Rule::in(TrackingService::ALLOWED_EVENT_TYPES),
            ],
            'event_at' => ['required', 'date'],
            'location_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'milestone_code' => ['nullable', 'string', 'max:50'],
        ], [
            'event_type.required' => __('shipments.errors.event_required'),
            'event_type.in' => __('shipments.errors.event_invalid'),
            'event_at.required' => __('shipments.errors.event_time_required'),
            'event_at.date' => __('shipments.errors.event_time_invalid'),
        ]);

        $trackingService->recordEvent($request, $shipment, $request->user(), $validated);

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', __('shipments.success.tracking_updated'));
    }
}
