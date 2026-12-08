<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\VoyageController;
use App\Models\Voyage;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoyageApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Voyage::query()->with([
            'vessel:id,name,imo_number',
            'carrier:id,code,name',
            'originPort:id,code,unlocode,name,city',
            'destinationPort:id,code,unlocode,name,city',
            'stops.port:id,code,unlocode,name,city',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('vessel_id')) {
            $query->where('vessel_id', $request->integer('vessel_id'));
        }

        $perPage = min(50, max(1, $request->integer('per_page', 15)));

        return response()->json($query->latest('scheduled_departure_at')->paginate($perPage)->withQueryString());
    }

    public function store(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->can('create', Voyage::class), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'voyage_number' => ['required', 'string', 'max:50', 'unique:voyages,voyage_number'],
            'vessel_id' => ['required', Rule::exists('vessels', 'id')->where('is_active', true)],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_port_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_port_id' => ['required', 'different:origin_port_id', Rule::exists('locations', 'id')->where('is_active', true)],
            'service_lane' => ['nullable', 'string', 'max:120'],
            'scheduled_departure_at' => ['required', 'date'],
            'scheduled_arrival_at' => ['required', 'date', 'after:scheduled_departure_at'],
            'status' => ['sometimes', Rule::in(VoyageController::STATUSES)],
        ]);

        $voyage = Voyage::create([
            ...$validated,
            'voyage_number' => strtoupper(trim($validated['voyage_number'])),
            'estimated_arrival_at' => $validated['scheduled_arrival_at'],
            'status' => $validated['status'] ?? 'SCHEDULED',
        ]);

        $auditLogService->record($request, 'VOYAGE_CREATED', 'Voyage', $voyage->id, null, [
            'voyage_number' => $voyage->voyage_number,
            'vessel_id' => $voyage->vessel_id,
        ]);

        return response()->json(['message' => __('maritime.voyages.created'), 'data' => $voyage], 201);
    }

    public function show(Voyage $voyage): JsonResponse
    {
        $voyage->load(['vessel', 'carrier', 'originPort', 'destinationPort', 'stops.port']);

        return response()->json(['data' => $voyage]);
    }
}
