<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Services\AisService;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VoyageController extends Controller
{
    public const STATUSES = [
        'SCHEDULED',
        'BOARDING_CARGO',
        'UNDERWAY',
        'ARRIVED',
        'COMPLETED',
        'DELAYED',
        'CANCELLED',
    ];

    public function index(Request $request): View
    {
        $query = Voyage::query()->with([
            'vessel:id,name,imo_number',
            'carrier:id,name',
            'originPort:id,name,city,unlocode',
            'destinationPort:id,name,city,unlocode',
        ])->withCount('shipments');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('voyage_number', 'like', "%{$search}%")
                    ->orWhere('service_lane', 'like', "%{$search}%")
                    ->orWhereHas('vessel', fn ($vq) => $vq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('vessel_id')) {
            $query->where('vessel_id', $request->integer('vessel_id'));
        }

        return view('maritime.voyages.index', [
            'voyages' => $query->latest('scheduled_departure_at')->paginate(12)->withQueryString(),
            'vessels' => Vessel::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
            'filters' => $request->only(['search', 'status', 'vessel_id']),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('create', Voyage::class), 403, __('maritime.common.forbidden'));

        return view('maritime.voyages.create', [
            'vessels' => Vessel::where('is_active', true)->orderBy('name')->get(['id', 'name', 'carrier_id']),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'ports' => Location::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city', 'unlocode']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('create', Voyage::class), 403, __('maritime.common.forbidden'));

        $validated = $this->validateVoyage($request);

        $voyage = DB::transaction(function () use ($request, $validated, $auditLogService) {
            $voyage = Voyage::create([
                'voyage_number' => strtoupper(trim($validated['voyage_number'])),
                'vessel_id' => $validated['vessel_id'],
                'carrier_id' => $validated['carrier_id'],
                'origin_port_id' => $validated['origin_port_id'],
                'destination_port_id' => $validated['destination_port_id'],
                'service_lane' => $validated['service_lane'] ?? null,
                'scheduled_departure_at' => $validated['scheduled_departure_at'],
                'scheduled_arrival_at' => $validated['scheduled_arrival_at'],
                'estimated_arrival_at' => $validated['estimated_arrival_at'] ?? $validated['scheduled_arrival_at'],
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncTransitStops($voyage, $validated['transit_port_ids'] ?? []);

            $auditLogService->record($request, 'VOYAGE_CREATED', 'Voyage', $voyage->id, null, [
                'voyage_number' => $voyage->voyage_number,
                'status' => $voyage->status,
            ]);

            return $voyage;
        });

        return redirect()->route('voyages.show', $voyage)->with('success', __('maritime.voyages.created'));
    }

    public function show(Request $request, Voyage $voyage, AisService $aisService): View
    {
        $voyage->load([
            'vessel',
            'carrier',
            'originPort',
            'destinationPort',
            'stops.port',
        ]);

        $shipments = $voyage->shipments()
            ->visibleTo($request->user())
            ->with(['customer:id,name', 'originLocation:id,city', 'destinationLocation:id,city'])
            ->latest()
            ->limit(15)
            ->get();

        $aisStatus = $voyage->vessel
            ? $aisService->getVesselStatus($voyage->vessel, $voyage, false)
            : null;

        return view('maritime.voyages.show', [
            'voyage' => $voyage,
            'shipments' => $shipments,
            'aisStatus' => $aisStatus,
        ]);
    }

    public function edit(Request $request, Voyage $voyage): View
    {
        abort_unless($request->user()->can('update', $voyage), 403, __('maritime.common.forbidden'));
        $voyage->load('stops');

        return view('maritime.voyages.edit', [
            'voyage' => $voyage,
            'vessels' => Vessel::where('is_active', true)->orderBy('name')->get(['id', 'name', 'carrier_id']),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'ports' => Location::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city', 'unlocode']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, Voyage $voyage, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('update', $voyage), 403, __('maritime.common.forbidden'));

        $validated = $this->validateVoyage($request, $voyage);

        DB::transaction(function () use ($request, $voyage, $validated, $auditLogService) {
            $old = ['status' => $voyage->status, 'estimated_arrival_at' => $voyage->estimated_arrival_at?->toDateTimeString()];

            $voyage->update([
                'voyage_number' => strtoupper(trim($validated['voyage_number'])),
                'vessel_id' => $validated['vessel_id'],
                'carrier_id' => $validated['carrier_id'],
                'origin_port_id' => $validated['origin_port_id'],
                'destination_port_id' => $validated['destination_port_id'],
                'service_lane' => $validated['service_lane'] ?? null,
                'scheduled_departure_at' => $validated['scheduled_departure_at'],
                'scheduled_arrival_at' => $validated['scheduled_arrival_at'],
                'estimated_arrival_at' => $validated['estimated_arrival_at'] ?? $voyage->estimated_arrival_at,
                'actual_departure_at' => $validated['actual_departure_at'] ?? $voyage->actual_departure_at,
                'actual_arrival_at' => $validated['actual_arrival_at'] ?? $voyage->actual_arrival_at,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            if (array_key_exists('transit_port_ids', $validated)) {
                $this->syncTransitStops($voyage, $validated['transit_port_ids'] ?? []);
            }

            $auditLogService->record($request, 'VOYAGE_UPDATED', 'Voyage', $voyage->id, $old, [
                'status' => $voyage->status,
                'estimated_arrival_at' => $voyage->estimated_arrival_at?->toDateTimeString(),
            ]);
        });

        return redirect()->route('voyages.show', $voyage)->with('success', __('maritime.voyages.updated'));
    }

    public function destroy(Request $request, Voyage $voyage, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('delete', $voyage), 403, __('maritime.common.forbidden'));

        if ($voyage->shipments()->exists()) {
            return redirect()->route('voyages.show', $voyage)->withErrors(['voyage' => __('maritime.voyages.cannot_delete_in_use')]);
        }

        $id = $voyage->id;
        $num = $voyage->voyage_number;
        $voyage->delete();

        $auditLogService->record($request, 'VOYAGE_DELETED', 'Voyage', $id, ['voyage_number' => $num], null);

        return redirect()->route('voyages.index')->with('success', __('maritime.voyages.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVoyage(Request $request, ?Voyage $voyage = null): array
    {
        return $request->validate([
            'voyage_number' => ['required', 'string', 'max:50', Rule::unique('voyages', 'voyage_number')->ignore($voyage?->id)],
            'vessel_id' => ['required', Rule::exists('vessels', 'id')->where('is_active', true)],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_port_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_port_id' => ['required', 'different:origin_port_id', Rule::exists('locations', 'id')->where('is_active', true)],
            'service_lane' => ['nullable', 'string', 'max:120'],
            'scheduled_departure_at' => ['required', 'date'],
            'scheduled_arrival_at' => ['required', 'date', 'after:scheduled_departure_at'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'actual_departure_at' => ['nullable', 'date'],
            'actual_arrival_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'transit_port_ids' => ['nullable', 'array', 'max:6'],
            'transit_port_ids.*' => ['nullable', Rule::exists('locations', 'id')->where('is_active', true)],
        ]);
    }

    /**
     * @param  array<int, int|string|null>  $transitPortIds
     */
    private function syncTransitStops(Voyage $voyage, array $transitPortIds): void
    {
        $voyage->stops()->delete();

        $voyage->stops()->create([
            'port_id' => $voyage->origin_port_id,
            'stop_order' => 1,
            'stop_type' => 'ORIGIN',
            'scheduled_departure_at' => $voyage->scheduled_departure_at,
            'status' => $voyage->actual_departure_at ? 'DEPARTED' : 'PLANNED',
        ]);

        $order = 2;
        $uniqueTransit = array_unique(array_filter(array_map('intval', $transitPortIds)));

        foreach ($uniqueTransit as $portId) {
            if ($portId === (int) $voyage->origin_port_id || $portId === (int) $voyage->destination_port_id) {
                continue;
            }

            $voyage->stops()->create([
                'port_id' => $portId,
                'stop_order' => $order++,
                'stop_type' => 'TRANSIT',
                'status' => 'PLANNED',
            ]);
        }

        $voyage->stops()->create([
            'port_id' => $voyage->destination_port_id,
            'stop_order' => $order,
            'stop_type' => 'DESTINATION',
            'scheduled_arrival_at' => $voyage->scheduled_arrival_at,
            'status' => $voyage->actual_arrival_at ? 'ARRIVED' : 'PLANNED',
        ]);
    }
}
