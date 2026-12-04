<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrackingApiController extends Controller
{
    public function index(Request $request, Shipment $shipment): JsonResponse
    {
        $user = $request->user();

        if (! $user->can('view', $shipment)) {
            return response()->json(['message' => __('shipments.errors.forbidden')], 403);
        }

        $events = $shipment->trackingEvents()
            ->with(['creator:id,name,role', 'vessel:id,name,imo_number', 'voyage:id,voyage_number'])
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
        TrackingService $trackingService
    ): JsonResponse {
        if (! $request->user()->can('updateTracking', $shipment)) {
            return response()->json(['message' => __('shipments.errors.forbidden')], 403);
        }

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
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $trackingEvent = $trackingService->recordEvent($request, $shipment, $request->user(), $validated);
        $updatedStatus = $shipment->fresh()->current_status;

        return response()->json([
            'message' => __('shipments.success.tracking_updated'),
            'data' => $trackingEvent,
            'shipment_status' => $updatedStatus,
            'current_status' => $updatedStatus,
        ], 201);
    }
}
