<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResourceApiController extends Controller
{
    public function carriers(): JsonResponse
    {
        return response()->json([
            'data' => Carrier::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeCarrier(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:150'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
        ]);

        $carrier = Carrier::create([
            ...$validated,
            'is_active' => true,
        ]);

        $auditLogService->record($request, 'CARRIER_CREATED', 'Carrier', $carrier->id, null, [
            'code' => $carrier->code,
            'name' => $carrier->name,
        ]);

        return response()->json([
            'message' => 'Carrier created successfully.',
            'data' => $carrier,
        ], 201);
    }

    public function locations(): JsonResponse
    {
        return response()->json([
            'data' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeLocation(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:locations,code'],
            'name' => ['required', 'string', 'max:150'],
            'location_type' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state_province' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $location = Location::create([
            ...$validated,
            'is_active' => true,
        ]);

        $auditLogService->record($request, 'LOCATION_CREATED', 'Location', $location->id, null, [
            'code' => $location->code,
            'name' => $location->name,
        ]);

        return response()->json([
            'message' => 'Location created successfully.',
            'data' => $location,
        ], 201);
    }
}
