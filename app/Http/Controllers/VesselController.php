<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Vessel;
use App\Services\Ais\OpenWatersAisProvider;
use App\Services\AisService;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class VesselController extends Controller
{
    public const VESSEL_TYPES = [
        'CONTAINER_SHIP',
        'FEEDER',
        'BULK_CARRIER',
        'GENERAL_CARGO',
        'RORO',
        'TANKER',
    ];

    public const OPERATIONAL_STATUSES = [
        'ACTIVE',
        'AT_SEA',
        'IN_PORT',
        'MAINTENANCE',
        'INACTIVE',
    ];

    public function index(Request $request, AisService $aisService): View
    {
        $query = Vessel::query()->with(['carrier:id,name,code', 'latestPosition', 'latestRealPosition']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('imo_number', 'like', "%{$search}%")
                    ->orWhere('mmsi', 'like', "%{$search}%")
                    ->orWhere('call_sign', 'like', "%{$search}%");
            });
        }

        if ($request->filled('vessel_type')) {
            $query->where('vessel_type', $request->input('vessel_type'));
        }

        if ($request->filled('status')) {
            $query->where('operational_status', $request->input('status'));
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->integer('carrier_id'));
        }

        $sort = in_array($request->input('sort'), ['name', 'capacity_teu', 'created_at'], true)
            ? $request->input('sort')
            : 'name';
        $direction = $request->input('dir') === 'desc' ? 'desc' : 'asc';

        $vesselsPaginator = $query->orderBy($sort, $direction)->paginate(12)->withQueryString();
        $demoFleetMapMarkers = Vessel::query()
            ->where('is_active', true)
            ->with('latestPosition')
            ->get()
            ->filter(fn (Vessel $v) => $v->latestPosition !== null && (bool) $v->latestPosition->is_mock)
            ->map(fn (Vessel $v): array => [
                'id' => $v->id,
                'name' => $v->name,
                'imo' => $v->imo_number,
                'mmsi' => $v->mmsi,
                'lat' => (float) $v->latestPosition->latitude,
                'lng' => (float) $v->latestPosition->longitude,
                'speed_knots' => $v->latestPosition->speed_knots !== null ? (float) $v->latestPosition->speed_knots : null,
                'course_deg' => $v->latestPosition->course_deg !== null ? (float) $v->latestPosition->course_deg : null,
                'observed_at' => $v->latestPosition->observed_at?->format('d M Y H:i'),
                'url' => route('vessels.show', $v),
                'is_mock' => true,
            ])
            ->values()
            ->all();

        return view('maritime.vessels.index', [
            'vessels' => $vesselsPaginator,
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'vesselTypes' => self::VESSEL_TYPES,
            'statuses' => self::OPERATIONAL_STATUSES,
            'filters' => $request->only(['search', 'vessel_type', 'status', 'carrier_id', 'sort', 'dir']),
            'aisDriver' => $aisService->activeDriver(),
            'aisOverview' => $request->user()->isAdmin() || $request->user()->isOperator()
                ? $aisService->getWorkerStatusSummary()
                : null,
            'corridorVessels' => $request->user()->isAdmin() || $request->user()->isOperator()
                ? $aisService->getCorridorSnapshot(12)
                : [],
            'demoFleetMapMarkers' => $demoFleetMapMarkers,
            'globalAisConfig' => [
                'tilesJsonUrl' => route('vessels.ais-global.tilejson'),
                'tileTemplateUrl' => url('/vessels/ais-global/tiles/{z}/{x}/{y}'),
                'statsUrl' => route('vessels.ais-global.stats'),
                'vesselDetailBaseUrl' => url('/vessels/ais-global/vessel'),
                'refreshSeconds' => max(10, (int) config('cargotrace.ais.openwaters.tile_cache_seconds', 10)),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('create', Vessel::class), 403, __('maritime.common.forbidden'));

        return view('maritime.vessels.create', [
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'vesselTypes' => self::VESSEL_TYPES,
            'statuses' => self::OPERATIONAL_STATUSES,
        ]);
    }

    public function store(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('create', Vessel::class), 403, __('maritime.common.forbidden'));

        $validated = $this->validateVessel($request);
        $vessel = Vessel::create($validated);

        $auditLogService->record($request, 'VESSEL_CREATED', 'Vessel', $vessel->id, null, [
            'imo_number' => $vessel->imo_number,
            'name' => $vessel->name,
        ]);

        return redirect()->route('vessels.show', $vessel)->with('success', __('maritime.vessels.created'));
    }

    public function show(Vessel $vessel, AisService $aisService): View
    {
        $vessel->load([
            'carrier',
            'voyages' => fn ($q) => $q->with(['originPort', 'destinationPort'])->latest('scheduled_departure_at')->limit(8),
            'latestPosition',
        ]);

        $activeVoyage = $vessel->voyages
            ->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])
            ->first();
        $aisStatus = $aisService->getVesselStatus($vessel, $activeVoyage, false);

        return view('maritime.vessels.show', [
            'vessel' => $vessel,
            'aisStatus' => $aisStatus,
            'activeVoyage' => $activeVoyage,
        ]);
    }

    public function refreshAis(Request $request, Vessel $vessel, AisService $aisService): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isOperator(), 403, __('maritime.common.forbidden'));

        $activeVoyage = $vessel->voyages()
            ->whereIn('status', ['UNDERWAY', 'BOARDING_CARGO', 'DELAYED', 'SCHEDULED'])
            ->latest('scheduled_departure_at')
            ->first();

        $status = $aisService->getVesselStatus($vessel, $activeVoyage, true);
        if (! empty($status['available'])) {
            return redirect()->route('vessels.show', $vessel)->with('success', __('maritime.ais.refreshed_status', [
                'status' => __('maritime.ais.statuses.' . ($status['feed_status'] ?? 'LIVE')),
            ]));
        }

        return redirect()->route('vessels.show', $vessel)->with('status', __('maritime.ais.refreshed_unavailable', [
            'status' => __('maritime.ais.statuses.' . ($status['feed_status'] ?? 'NO_COVERAGE')),
        ]));
    }

    public function syncCorridors(Request $request, AisService $aisService): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isOperator(), 403, __('maritime.common.forbidden'));

        $summary = $aisService->syncIndonesianCorridorsSnapshot();
        if (! $summary['ok']) {
            return redirect()->route('vessels.index')->with('status', __('maritime.ais.corridor_sync_failed'));
        }

        return redirect()->route('vessels.index')->with('success', __('maritime.ais.corridor_sync_success', [
            'seen' => $summary['events_seen'],
            'persisted' => $summary['vessels_persisted'],
        ]));
    }

    public function edit(Request $request, Vessel $vessel): View
    {
        abort_unless($request->user()->can('update', $vessel), 403, __('maritime.common.forbidden'));

        return view('maritime.vessels.edit', [
            'vessel' => $vessel,
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'vesselTypes' => self::VESSEL_TYPES,
            'statuses' => self::OPERATIONAL_STATUSES,
        ]);
    }

    public function update(Request $request, Vessel $vessel, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('update', $vessel), 403, __('maritime.common.forbidden'));

        $validated = $this->validateVessel($request, $vessel);
        $old = $vessel->only(array_keys($validated));
        $vessel->update($validated);

        $auditLogService->record($request, 'VESSEL_UPDATED', 'Vessel', $vessel->id, $old, $vessel->only(array_keys($validated)));

        return redirect()->route('vessels.show', $vessel)->with('success', __('maritime.vessels.updated'));
    }

    public function destroy(Request $request, Vessel $vessel, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('delete', $vessel), 403, __('maritime.common.forbidden'));

        if ($vessel->voyages()->exists() || $vessel->shipments()->exists()) {
            return redirect()->route('vessels.show', $vessel)->withErrors(['vessel' => __('maritime.vessels.cannot_delete_in_use')]);
        }

        $vesselId = $vessel->id;
        $imo = $vessel->imo_number;
        $vessel->delete();

        $auditLogService->record($request, 'VESSEL_DELETED', 'Vessel', $vesselId, ['imo_number' => $imo], null);

        return redirect()->route('vessels.index')->with('success', __('maritime.vessels.deleted'));
    }

    public function globalTilesJson(OpenWatersAisProvider $provider): JsonResponse
    {
        $tileTemplate = url('/vessels/ais-global/tiles/{z}/{x}/{y}');
        $result = $provider->fetchTileJson($tileTemplate);

        if (empty($result['available']) || empty($result['tilejson'])) {
            return response()->json([
                'available' => false,
                'status' => $result['status'] ?? 'UNAVAILABLE',
                'error' => $result['error'] ?? 'UPSTREAM_UNAVAILABLE',
            ], 503);
        }

        return response()
            ->json($result['tilejson'], 200)
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function globalVectorTile(int $z, int $x, int $y, OpenWatersAisProvider $provider): Response
    {
        $tile = $provider->fetchVectorTile($z, $x, $y);

        if (empty($tile['ok'])) {
            return response('', $tile['http_status'] ?? 503, [
                'Cache-Control' => 'no-store',
                'X-CargoTrace-AIS-Status' => 'UNAVAILABLE',
            ]);
        }

        $ttl = max(10, (int) config('cargotrace.ais.openwaters.tile_cache_seconds', 10));

        if (! empty($tile['empty'])) {
            return response('', 204, [
                'Cache-Control' => "public, max-age={$ttl}",
            ]);
        }

        return response((string) ($tile['body'] ?? ''), 200, [
            'Content-Type' => (string) ($tile['content_type'] ?? 'application/vnd.mapbox-vector-tile'),
            'Cache-Control' => "public, max-age={$ttl}",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function globalStats(OpenWatersAisProvider $provider): JsonResponse
    {
        $stats = $provider->fetchNetworkStats();

        if (empty($stats['available'])) {
            return response()->json($stats, 503);
        }

        return response()
            ->json($stats, 200)
            ->header('Cache-Control', 'public, max-age=30');
    }

    public function globalVesselSnapshot(string $mmsi, OpenWatersAisProvider $provider): JsonResponse
    {
        $data = $provider->fetchSingleVesselSnapshot($mmsi);
        $status = ! empty($data['available']) ? 200 : (($data['status'] ?? '') === 'NO_COVERAGE' ? 404 : 503);

        return response()->json($data, $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVessel(Request $request, ?Vessel $vessel = null): array
    {
        $validated = $request->validate([
            'imo_number' => ['required', 'string', 'max:20', Rule::unique('vessels', 'imo_number')->ignore($vessel?->id)],
            'mmsi' => ['nullable', 'string', 'max:20', Rule::unique('vessels', 'mmsi')->ignore($vessel?->id)],
            'call_sign' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'vessel_type' => ['required', Rule::in(self::VESSEL_TYPES)],
            'flag_country' => ['nullable', 'string', 'max:100'],
            'flag_code' => ['nullable', 'string', 'size:2'],
            'carrier_id' => ['nullable', Rule::exists('carriers', 'id')->where('is_active', true)],
            'capacity_teu' => ['nullable', 'integer', 'min:1', 'max:30000'],
            'deadweight_tonnage' => ['nullable', 'numeric', 'min:1'],
            'service_speed_knots' => ['nullable', 'numeric', 'min:1', 'max:45'],
            'operational_status' => ['required', Rule::in(self::OPERATIONAL_STATUSES)],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['imo_number'] = strtoupper(trim($validated['imo_number']));
        $validated['flag_code'] = isset($validated['flag_code']) ? strtoupper(trim($validated['flag_code'])) : null;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : ($vessel?->is_active ?? true);

        return $validated;
    }
}
