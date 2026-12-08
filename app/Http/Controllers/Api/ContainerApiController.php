<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ContainerController;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\Shipment;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContainerApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Container::query()
            ->with(['shipment:id,shipment_number,customer_id,operator_id', 'voyage:id,voyage_number'])
            ->where(function ($scope) use ($user) {
                if ($user->isAdmin()) {
                    return;
                }

                $scope->whereHas('shipment', fn ($sq) => $sq->visibleTo($user));
            });

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('container_number', 'like', "%{$search}%")
                    ->orWhere('seal_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min(50, max(1, $request->integer('per_page', 15)));

        return response()->json($query->latest()->paginate($perPage)->withQueryString());
    }

    public function store(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('create', Container::class), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'container_number' => ['required', 'string', 'max:20', 'unique:containers,container_number'],
            'shipment_id' => ['nullable', Rule::exists('shipments', 'id')],
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')],
            'size_type' => ['required', Rule::in(ContainerController::SIZE_TYPES)],
            'seal_number' => ['nullable', 'string', 'max:50'],
            'cargo_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'is_reefer' => ['sometimes', 'boolean'],
            'is_hazmat' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(ContainerController::STATUSES)],
        ]);

        if (! empty($validated['shipment_id'])) {
            $shipment = Shipment::findOrFail($validated['shipment_id']);
            abort_unless($user->isAdmin() || $user->can('updateTracking', $shipment), 403, __('maritime.common.forbidden'));
            $validated['voyage_id'] ??= $shipment->voyage_id;
        }

        $container = Container::create([
            ...$validated,
            'container_number' => strtoupper(trim($validated['container_number'])),
            'status' => $validated['status'] ?? 'STUFFED',
        ]);

        if ($container->shipment) {
            $container->shipment->update(['container_count' => $container->shipment->containers()->count()]);
        }

        $auditLogService->record($request, 'CONTAINER_CREATED', 'Container', $container->id, null, [
            'container_number' => $container->container_number,
            'shipment_id' => $container->shipment_id,
        ]);

        return response()->json(['message' => __('maritime.containers.created'), 'data' => $container], 201);
    }

    public function show(Request $request, Container $container): JsonResponse
    {
        abort_unless($request->user()->can('view', $container), 403, __('maritime.common.forbidden'));
        $container->load(['shipment:id,shipment_number', 'voyage:id,voyage_number', 'items']);

        return response()->json(['data' => $container]);
    }
}
