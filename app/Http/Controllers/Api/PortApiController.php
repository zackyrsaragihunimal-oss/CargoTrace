<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PortController;
use App\Models\Location;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PortApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Location::query()->where('is_active', true);

        if ($request->boolean('sea_ports_only', true)) {
            $query->where('is_sea_port', true);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('unlocode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('country_code')) {
            $query->where('country_code', strtoupper((string) $request->input('country_code')));
        }

        $perPage = min(100, max(1, $request->integer('per_page', 25)));

        return response()->json($query->orderBy('name')->paginate($perPage)->withQueryString());
    }

    public function store(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:locations,code'],
            'unlocode' => ['nullable', 'string', 'max:10'],
            'name' => ['required', 'string', 'max:150'],
            'location_type' => ['sometimes', Rule::in(['PORT', 'HUB', 'WAREHOUSE', 'OFFICE'])],
            'port_category' => ['nullable', Rule::in(PortController::PORT_CATEGORIES)],
            'berth_count' => ['nullable', 'integer', 'min:1'],
            'max_draft_meters' => ['nullable', 'numeric', 'min:1'],
            'city' => ['required', 'string', 'max:100'],
            'state_province' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $port = Location::create([
            ...$validated,
            'location_type' => $validated['location_type'] ?? 'PORT',
            'is_sea_port' => true,
            'is_active' => true,
        ]);

        $auditLogService->record($request, 'PORT_CREATED', 'Location', $port->id, null, [
            'code' => $port->code,
            'unlocode' => $port->unlocode,
            'name' => $port->name,
        ]);

        return response()->json(['message' => __('maritime.ports.created'), 'data' => $port], 201);
    }

    public function show(Location $port): JsonResponse
    {
        return response()->json(['data' => $port]);
    }
}
