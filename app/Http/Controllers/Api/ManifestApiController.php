<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ManifestController;
use App\Models\Manifest;
use App\Models\Shipment;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManifestApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Manifest::query()
            ->with(['shipment:id,shipment_number,customer_id,operator_id', 'voyage:id,voyage_number'])
            ->whereHas('shipment', fn ($sq) => $sq->visibleTo($user));

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('manifest_number', 'like', "%{$search}%")
                    ->orWhere('bill_of_lading_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('customs_status')) {
            $query->where('customs_status', $request->input('customs_status'));
        }

        $perPage = min(50, max(1, $request->integer('per_page', 15)));

        return response()->json($query->latest()->paginate($perPage)->withQueryString());
    }

    public function store(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('create', Manifest::class), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'manifest_number' => ['required', 'string', 'max:60', 'unique:manifests,manifest_number'],
            'shipment_id' => ['required', Rule::exists('shipments', 'id')],
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')],
            'bill_of_lading_number' => ['nullable', 'string', 'max:60'],
            'shipper_name' => ['nullable', 'string', 'max:150'],
            'consignee_name' => ['nullable', 'string', 'max:150'],
            'customs_status' => ['sometimes', Rule::in(ManifestController::CUSTOMS_STATUSES)],
            'total_packages' => ['sometimes', 'integer', 'min:0'],
            'gross_weight_kg' => ['sometimes', 'numeric', 'min:0'],
            'total_volume_cbm' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        abort_unless($user->isAdmin() || $user->can('updateTracking', $shipment), 403, __('maritime.common.forbidden'));

        $manifest = Manifest::create([
            ...$validated,
            'manifest_number' => strtoupper(trim($validated['manifest_number'])),
            'voyage_id' => $validated['voyage_id'] ?? $shipment->voyage_id,
            'customs_status' => $validated['customs_status'] ?? 'DRAFT',
            'created_by' => $user->id,
        ]);

        $auditLogService->record($request, 'MANIFEST_CREATED', 'Manifest', $manifest->id, null, [
            'manifest_number' => $manifest->manifest_number,
            'shipment_id' => $manifest->shipment_id,
        ]);

        return response()->json(['message' => __('maritime.manifests.created'), 'data' => $manifest], 201);
    }

    public function show(Request $request, Manifest $manifest): JsonResponse
    {
        abort_unless($request->user()->can('view', $manifest), 403, __('maritime.common.forbidden'));
        $manifest->load(['shipment:id,shipment_number', 'voyage:id,voyage_number', 'items']);

        return response()->json(['data' => $manifest]);
    }
}
