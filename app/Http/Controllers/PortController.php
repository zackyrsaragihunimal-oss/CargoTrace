<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\ExternalWeatherService;
use App\Services\MaritimeNewsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PortController extends Controller
{
    public const PORT_CATEGORIES = [
        'DOMESTIC_HUB',
        'INTERNATIONAL_HUB',
        'CONTAINER_TERMINAL',
        'FEEDER_PORT',
    ];

    public function index(Request $request): View
    {
        $query = Location::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('unlocode', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('country')) {
            $query->where('country', $request->input('country'));
        }

        if ($request->filled('port_category')) {
            $query->where('port_category', $request->input('port_category'));
        }

        $countries = Location::query()->select('country')->whereNotNull('country')->distinct()->orderBy('country')->pluck('country');

        return view('maritime.ports.index', [
            'ports' => $query->orderByDesc('is_sea_port')->orderBy('name')->paginate(12)->withQueryString(),
            'countries' => $countries,
            'categories' => self::PORT_CATEGORIES,
            'filters' => $request->only(['search', 'country', 'port_category']),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        return view('maritime.ports.create', [
            'categories' => self::PORT_CATEGORIES,
        ]);
    }

    public function store(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        $validated = $this->validatePort($request);
        $port = Location::create($validated);

        $auditLogService->record($request, 'PORT_CREATED', 'Location', $port->id, null, [
            'code' => $port->code,
            'unlocode' => $port->unlocode,
            'name' => $port->name,
        ]);

        return redirect()->route('ports.show', $port)->with('success', __('maritime.ports.created'));
    }

    public function show(
        Location $port,
        ExternalWeatherService $weatherService,
        MaritimeNewsService $newsService
    ): View {
        $port->load([
            'originVoyages' => fn ($q) => $q->with(['vessel', 'destinationPort'])->latest('scheduled_departure_at')->limit(6),
            'destinationVoyages' => fn ($q) => $q->with(['vessel', 'originPort'])->latest('scheduled_arrival_at')->limit(6),
        ]);

        $weather = $weatherService->getConditionsForCoordinates(
            $port->latitude !== null ? (float) $port->latitude : null,
            $port->longitude !== null ? (float) $port->longitude : null,
            $port->name . ' (' . $port->city . ')'
        );

        $portNews = $newsService->getLatestNews(6, $port->id);

        return view('maritime.ports.show', [
            'port' => $port,
            'weather' => $weather,
            'portNews' => $portNews,
        ]);
    }

    public function edit(Request $request, Location $port): View
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        return view('maritime.ports.edit', [
            'port' => $port,
            'categories' => self::PORT_CATEGORIES,
        ]);
    }

    public function update(Request $request, Location $port, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        $validated = $this->validatePort($request, $port);
        $old = $port->only(array_keys($validated));
        $port->update($validated);

        $auditLogService->record($request, 'PORT_UPDATED', 'Location', $port->id, $old, $port->only(array_keys($validated)));

        return redirect()->route('ports.show', $port)->with('success', __('maritime.ports.updated'));
    }

    public function destroy(Request $request, Location $port, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, __('maritime.common.forbidden'));

        if ($port->originShipments()->exists()
            || $port->destinationShipments()->exists()
            || $port->originVoyages()->exists()
            || $port->destinationVoyages()->exists()) {
            return redirect()->route('ports.show', $port)->withErrors(['port' => __('maritime.ports.cannot_delete_in_use')]);
        }

        $portId = $port->id;
        $name = $port->name;
        $port->delete();

        $auditLogService->record($request, 'PORT_DELETED', 'Location', $portId, ['name' => $name], null);

        return redirect()->route('ports.index')->with('success', __('maritime.ports.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePort(Request $request, ?Location $port = null): array
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:30', Rule::unique('locations', 'code')->ignore($port?->id)],
            'unlocode' => ['nullable', 'string', 'max:10'],
            'name' => ['required', 'string', 'max:150'],
            'location_type' => ['required', Rule::in(['PORT', 'HUB', 'WAREHOUSE', 'OFFICE'])],
            'port_category' => ['nullable', Rule::in(self::PORT_CATEGORIES)],
            'berth_count' => ['nullable', 'integer', 'min:1', 'max:200'],
            'max_draft_meters' => ['nullable', 'numeric', 'min:1', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state_province' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'is_sea_port' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['unlocode'])) {
            $validated['unlocode'] = strtoupper(trim($validated['unlocode']));
        }
        if (! empty($validated['country_code'])) {
            $validated['country_code'] = strtoupper(trim($validated['country_code']));
        }
        $validated['is_sea_port'] = $request->has('is_sea_port') ? $request->boolean('is_sea_port') : ($validated['location_type'] === 'PORT');
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : ($port?->is_active ?? true);

        return $validated;
    }
}
