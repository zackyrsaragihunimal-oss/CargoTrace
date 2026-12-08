<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\VesselController;
use App\Models\Vessel;
use App\Services\AisService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VesselApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Vessel::query()->with(['carrier:id,code,name', 'latestPosition']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('imo_number', 'like', "%{$search}%")
                    ->orWhere('mmsi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('vessel_type')) {
            $query->where('vessel_type', $request->input('vessel_type'));
        }

        if ($request->filled('status')) {
            $query->where('operational_status', $request->input('status'));
        }

        $perPage = min(50, max(1, $request->integer('per_page', 15)));

        return response()->json($query->orderBy('name')->paginate($perPage)->withQueryString());
    }

    public function store(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->can('create', Vessel::class), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'imo_number' => ['required', 'string', 'max:20', 'unique:vessels,imo_number'],
            'mmsi' => ['nullable', 'string', 'max:20', 'unique:vessels,mmsi'],
            'call_sign' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'vessel_type' => ['required', Rule::in(VesselController::VESSEL_TYPES)],
            'flag_country' => ['nullable', 'string', 'max:100'],
            'flag_code' => ['nullable', 'string', 'size:2'],
            'carrier_id' => ['nullable', Rule::exists('carriers', 'id')->where('is_active', true)],
            'capacity_teu' => ['nullable', 'integer', 'min:1'],
            'deadweight_tonnage' => ['nullable', 'numeric', 'min:1'],
            'service_speed_knots' => ['nullable', 'numeric', 'min:1'],
            'operational_status' => ['sometimes', Rule::in(VesselController::OPERATIONAL_STATUSES)],
        ]);

        $vessel = Vessel::create([
            ...$validated,
            'imo_number' => strtoupper(trim($validated['imo_number'])),
            'operational_status' => $validated['operational_status'] ?? 'ACTIVE',
            'is_active' => true,
        ]);

        $auditLogService->record($request, 'VESSEL_CREATED', 'Vessel', $vessel->id, null, ['imo_number' => $vessel->imo_number]);

        return response()->json(['message' => __('maritime.vessels.created'), 'data' => $vessel], 201);
    }

    public function show(Vessel $vessel, AisService $aisService): JsonResponse
    {
        $vessel->load(['carrier:id,code,name', 'voyages' => fn ($q) => $q->latest('scheduled_departure_at')->limit(5)]);
        $activeVoyage = $vessel->voyages->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])->first();

        return response()->json([
            'data' => $vessel,
            'ais' => $aisService->getVesselStatus($vessel, $activeVoyage, false),
        ]);
    }

    public function update(Request $request, Vessel $vessel, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->can('update', $vessel), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'vessel_type' => ['sometimes', Rule::in(VesselController::VESSEL_TYPES)],
            'operational_status' => ['sometimes', Rule::in(VesselController::OPERATIONAL_STATUSES)],
            'capacity_teu' => ['nullable', 'integer', 'min:1'],
            'service_speed_knots' => ['nullable', 'numeric', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $vessel->only(array_keys($validated));
        $vessel->update($validated);

        $auditLogService->record($request, 'VESSEL_UPDATED', 'Vessel', $vessel->id, $old, $vessel->only(array_keys($validated)));

        return response()->json(['message' => __('maritime.vessels.updated'), 'data' => $vessel]);
    }

    public function destroy(Request $request, Vessel $vessel, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->can('delete', $vessel), 403, __('maritime.common.forbidden'));

        if ($vessel->voyages()->exists() || $vessel->shipments()->exists()) {
            return response()->json(['message' => __('maritime.vessels.cannot_delete_in_use')], 422);
        }

        $id = $vessel->id;
        $imo = $vessel->imo_number;
        $vessel->delete();

        $auditLogService->record($request, 'VESSEL_DELETED', 'Vessel', $id, ['imo_number' => $imo], null);

        return response()->json(['message' => __('maritime.vessels.deleted')]);
    }

    public function position(Request $request, Vessel $vessel, AisService $aisService): JsonResponse
    {
        $user = $request->user();
        $refresh = $request->isMethod('post') || $request->boolean('refresh');
        if ($refresh && ! ($user->isAdmin() || $user->isOperator())) {
            return response()->json(['message' => __('maritime.common.forbidden')], 403);
        }

        if ($user->isCustomer()) {
            $hasAccess = $user->shipments()
                ->where(function ($query) use ($vessel): void {
                    $query->where('vessel_id', $vessel->id)
                        ->orWhereHas('voyage', fn ($voyageQuery) => $voyageQuery->where('vessel_id', $vessel->id));
                })
                ->exists();

            if (! $hasAccess) {
                return response()->json(['message' => __('maritime.common.forbidden')], 403);
            }
        }

        $activeVoyage = $vessel->voyages()
            ->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])
            ->latest('scheduled_departure_at')
            ->first();

        $ais = $aisService->getVesselStatus($vessel, $activeVoyage, $refresh);
        if ($user->isCustomer()) {
            // Never expose operational worker internals to customer role.
            unset($ais['worker_status']);
        }

        return response()->json([
            'vessel' => $vessel->only(['id', 'name', 'imo_number', 'mmsi']),
            'ais' => $ais,
        ]);
    }
}
