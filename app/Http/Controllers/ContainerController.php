<?php

namespace App\Http\Controllers;

use App\Models\Container;
use App\Models\Shipment;
use App\Models\Voyage;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContainerController extends Controller
{
    public const SIZE_TYPES = ['20GP', '40GP', '40HC', '20RF', '40RF', '20OT'];

    public const STATUSES = ['EMPTY', 'STUFFED', 'GATE_IN', 'LOADED', 'IN_TRANSIT', 'DISCHARGED', 'DELIVERED'];

    public function index(Request $request): View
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
                    ->orWhere('seal_number', 'like', "%{$search}%")
                    ->orWhereHas('shipment', fn ($sq) => $sq->where('shipment_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('size_type')) {
            $query->where('size_type', $request->input('size_type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return view('maritime.containers.index', [
            'containers' => $query->latest()->paginate(12)->withQueryString(),
            'sizeTypes' => self::SIZE_TYPES,
            'statuses' => self::STATUSES,
            'filters' => $request->only(['search', 'size_type', 'status']),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('create', Container::class), 403, __('maritime.common.forbidden'));

        return view('maritime.containers.create', [
            'shipments' => Shipment::query()->visibleTo($request->user())->latest()->limit(60)->get(['id', 'shipment_number', 'voyage_id']),
            'voyages' => Voyage::latest('scheduled_departure_at')->limit(40)->get(['id', 'voyage_number']),
            'sizeTypes' => self::SIZE_TYPES,
            'statuses' => self::STATUSES,
            'prefillShipmentId' => $request->integer('shipment_id') ?: null,
        ]);
    }

    public function store(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('create', Container::class), 403, __('maritime.common.forbidden'));

        $validated = $this->validateContainer($request);

        if (! empty($validated['shipment_id'])) {
            $shipment = Shipment::findOrFail($validated['shipment_id']);
            abort_unless($user->isAdmin() || $user->can('updateTracking', $shipment), 403, __('maritime.common.forbidden'));
            $validated['voyage_id'] ??= $shipment->voyage_id;
        }

        $container = Container::create($validated);

        if ($container->shipment) {
            $container->shipment->update(['container_count' => $container->shipment->containers()->count()]);
        }

        $auditLogService->record($request, 'CONTAINER_CREATED', 'Container', $container->id, null, [
            'container_number' => $container->container_number,
            'shipment_id' => $container->shipment_id,
        ]);

        return redirect()->route('containers.show', $container)->with('success', __('maritime.containers.created'));
    }

    public function show(Request $request, Container $container): View
    {
        abort_unless($request->user()->can('view', $container), 403, __('maritime.common.forbidden'));

        $container->load(['shipment.originLocation', 'shipment.destinationLocation', 'voyage.vessel', 'items']);

        return view('maritime.containers.show', [
            'container' => $container,
        ]);
    }

    public function edit(Request $request, Container $container): View
    {
        abort_unless($request->user()->can('update', $container), 403, __('maritime.common.forbidden'));

        return view('maritime.containers.edit', [
            'container' => $container,
            'shipments' => Shipment::query()->visibleTo($request->user())->latest()->limit(60)->get(['id', 'shipment_number', 'voyage_id']),
            'voyages' => Voyage::latest('scheduled_departure_at')->limit(40)->get(['id', 'voyage_number']),
            'sizeTypes' => self::SIZE_TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, Container $container, AuditLogService $auditLogService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('update', $container), 403, __('maritime.common.forbidden'));

        $validated = $this->validateContainer($request, $container);
        if (! empty($validated['shipment_id'])) {
            $shipment = Shipment::findOrFail($validated['shipment_id']);
            abort_unless($user->isAdmin() || $user->can('updateTracking', $shipment), 403, __('maritime.common.forbidden'));
            $validated['voyage_id'] ??= $shipment->voyage_id;
        }

        $previousShipmentId = $container->shipment_id;
        $old = ['status' => $container->status, 'seal_number' => $container->seal_number, 'shipment_id' => $container->shipment_id];
        $container->update($validated);
        $container->refresh();

        if ($previousShipmentId && $previousShipmentId !== $container->shipment_id) {
            Shipment::whereKey($previousShipmentId)->update([
                'container_count' => Container::where('shipment_id', $previousShipmentId)->count(),
            ]);
        }

        if ($container->shipment_id) {
            Shipment::whereKey($container->shipment_id)->update([
                'container_count' => Container::where('shipment_id', $container->shipment_id)->count(),
            ]);
        }

        $auditLogService->record($request, 'CONTAINER_UPDATED', 'Container', $container->id, $old, [
            'status' => $container->status,
            'seal_number' => $container->seal_number,
        ]);

        return redirect()->route('containers.show', $container)->with('success', __('maritime.containers.updated'));
    }

    public function destroy(Request $request, Container $container, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('delete', $container), 403, __('maritime.common.forbidden'));

        $shipment = $container->shipment;
        $id = $container->id;
        $num = $container->container_number;
        $container->delete();

        if ($shipment) {
            $shipment->update(['container_count' => $shipment->containers()->count()]);
        }

        $auditLogService->record($request, 'CONTAINER_DELETED', 'Container', $id, ['container_number' => $num], null);

        return redirect()->route('containers.index')->with('success', __('maritime.containers.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateContainer(Request $request, ?Container $container = null): array
    {
        $validated = $request->validate([
            'container_number' => ['required', 'string', 'max:20', Rule::unique('containers', 'container_number')->ignore($container?->id)],
            'shipment_id' => ['nullable', Rule::exists('shipments', 'id')],
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')],
            'size_type' => ['required', Rule::in(self::SIZE_TYPES)],
            'seal_number' => ['nullable', 'string', 'max:50'],
            'tare_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'max_payload_kg' => ['nullable', 'numeric', 'min:0'],
            'cargo_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'volume_cbm' => ['nullable', 'numeric', 'min:0'],
            'temperature_c' => ['nullable', 'numeric', 'between:-40,40'],
            'is_reefer' => ['sometimes', 'boolean'],
            'is_hazmat' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $validated['container_number'] = strtoupper(trim($validated['container_number']));
        $validated['is_reefer'] = $request->boolean('is_reefer');
        $validated['is_hazmat'] = $request->boolean('is_hazmat');

        return $validated;
    }
}
