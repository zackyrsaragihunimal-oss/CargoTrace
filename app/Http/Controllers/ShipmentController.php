<?php

namespace App\Http\Controllers;

use App\Events\AdminDashboardStatsUpdated;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vessel;
use App\Models\Voyage;
use App\Services\AdminDashboardStatsService;
use App\Services\AisService;
use App\Services\AuditLogService;
use App\Services\ExternalWeatherService;
use App\Services\NotificationService;
use App\Services\ShipmentMapService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    /**
     * Menampilkan daftar shipment sesuai hak akses pengguna.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $shipments = Shipment::with([
            'customer',
            'operator',
            'carrier',
            'originLocation',
            'destinationLocation',
        ])->visibleTo($user);

        // Pencarian nomor shipment atau jenis cargo.
        if ($request->filled('search')) {
            $search = $request->input('search');

            $shipments->where(function ($query) use ($search) {
                $query->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan status shipment.
        if ($request->filled('status')) {
            $shipments->where('current_status', $request->input('status'));
        }

        // Filter berdasarkan carrier.
        if ($request->filled('carrier_id')) {
            $shipments->where('carrier_id', $request->integer('carrier_id'));
        }

        // Filter khusus shipment yang terlambat.
        if ($request->boolean('delayed')) {
            $shipments->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
                ->whereRaw('COALESCE(estimated_arrival_at, expected_arrival_at) < ?', [now()]);
        }

        $shipments = $shipments
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'carrierId' => $request->input('carrier_id'),
            'delayedOnly' => $request->boolean('delayed'),
        ]);
    }

    /**
     * Menampilkan formulir tambah shipment.
     */
    public function create(): View
    {
        $customers = User::where('role', 'customer')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $carriers = Carrier::where('is_active', true)
            ->orderBy('name')
            ->get();

        $locations = Location::where('is_active', true)
            ->orderByDesc('is_sea_port')
            ->orderBy('name')
            ->get();

        return view('shipments.create', [
            'customers' => $customers,
            'carriers' => $carriers,
            'locations' => $locations,
            'vessels' => Vessel::where('is_active', true)->orderBy('name')->get(['id', 'name', 'imo_number']),
            'voyages' => Voyage::with(['originPort:id,city', 'destinationPort:id,city'])->latest('scheduled_departure_at')->limit(40)->get(),
        ]);
    }

    /**
     * Memvalidasi dan menyimpan shipment baru.
     */
    public function store(Request $request, AuditLogService $auditLogService, AdminDashboardStatsService $adminDashboardStatsService, NotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('users', 'id')
                    ->where('role', 'customer')
                    ->where('is_active', true),
            ],

            'carrier_id' => [
                'required',
                Rule::exists('carriers', 'id')
                    ->where('is_active', true),
            ],

            'origin_location_id' => [
                'required',
                Rule::exists('locations', 'id')
                    ->where('is_active', true),
            ],

            'destination_location_id' => [
                'required',
                'different:origin_location_id',
                Rule::exists('locations', 'id')
                    ->where('is_active', true),
            ],

            'cargo_type' => ['required', 'string', 'max:100'],

            'total_weight_kg' => [
                'nullable',
                'numeric',
                'min:0.001',
            ],

            'total_volume_m3' => [
                'nullable',
                'numeric',
                'min:0.001',
            ],

            'expected_departure_at' => [
                'required',
                'date',
            ],

            'expected_arrival_at' => [
                'required',
                'date',
                'after:expected_departure_at',
            ],

            'vessel_id' => ['nullable', Rule::exists('vessels', 'id')->where('is_active', true)],
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')],
            'bill_of_lading_number' => ['nullable', 'string', 'max:60'],
            'booking_reference' => ['nullable', 'string', 'max:60', 'unique:shipments,booking_reference'],
            'incoterms' => ['nullable', Rule::in(['FOB', 'CIF', 'CFR', 'EXW', 'DDP', 'DAP'])],
            'shipping_mode' => ['nullable', Rule::in(['FCL', 'LCL', 'BULK', 'RORO'])],
            'maritime_notes' => ['nullable', 'string', 'max:2000'],

            'items' => ['nullable', 'array', 'max:20'],
            'items.*.item_name' => ['required_with:items.*', 'string', 'max:150'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.unit_weight_kg' => ['nullable', 'numeric', 'min:0.001'],
            'items.*.unit_volume_m3' => ['nullable', 'numeric', 'min:0.001'],
        ], [
            'customer_id.required' => __('shipments.validation.customer_required'),
            'customer_id.exists' => __('shipments.validation.customer_exists'),
            'carrier_id.required' => __('shipments.validation.carrier_required'),
            'carrier_id.exists' => __('shipments.validation.carrier_exists'),
            'origin_location_id.required' => __('shipments.validation.origin_required'),
            'origin_location_id.exists' => __('shipments.validation.origin_exists'),
            'destination_location_id.required' => __('shipments.validation.destination_required'),
            'destination_location_id.exists' => __('shipments.validation.destination_exists'),
            'destination_location_id.different' => __('shipments.validation.destination_different'),
            'cargo_type.required' => __('shipments.validation.cargo_required'),
            'cargo_type.max' => __('shipments.validation.cargo_max'),
            'total_weight_kg.min' => __('shipments.validation.weight_min'),
            'total_volume_m3.min' => __('shipments.validation.volume_min'),
            'expected_departure_at.required' => __('shipments.validation.departure_required'),
            'expected_arrival_at.required' => __('shipments.validation.arrival_required'),
            'expected_arrival_at.after' => __('shipments.validation.arrival_after'),
        ]);

        // Membuat nomor shipment otomatis dan memastikan nomor unik.
        do {
            $shipmentNumber = 'CT-' . now()->format('Ymd') . '-'
                . strtoupper(bin2hex(random_bytes(3)));
        } while (Shipment::where('shipment_number', $shipmentNumber)->exists());

        // Menyimpan shipment dalam transaksi database.
        DB::transaction(function () use ($validated, $request, $shipmentNumber, $auditLogService, $notificationService) {
            $voyageId = $validated['voyage_id'] ?? null;
            $vesselId = $validated['vessel_id'] ?? null;

            if ($voyageId && ! $vesselId) {
                $vesselId = Voyage::whereKey($voyageId)->value('vessel_id');
            }

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'booking_reference' => ! empty($validated['booking_reference']) ? strtoupper(trim($validated['booking_reference'])) : null,
                'bill_of_lading_number' => ! empty($validated['bill_of_lading_number']) ? strtoupper(trim($validated['bill_of_lading_number'])) : null,
                'customer_id' => $validated['customer_id'],
                'carrier_id' => $validated['carrier_id'],
                'voyage_id' => $voyageId,
                'vessel_id' => $vesselId,
                'operator_id' => $request->user()->isOperator() ? $request->user()->id : null,
                'origin_location_id' => $validated['origin_location_id'],
                'destination_location_id' => $validated['destination_location_id'],
                'cargo_type' => $validated['cargo_type'],
                'incoterms' => $validated['incoterms'] ?? null,
                'shipping_mode' => $validated['shipping_mode'] ?? 'FCL',
                'total_weight_kg' => $validated['total_weight_kg'] ?? null,
                'total_volume_m3' => $validated['total_volume_m3'] ?? null,
                'expected_departure_at' => $validated['expected_departure_at'],
                'expected_arrival_at' => $validated['expected_arrival_at'],
                'estimated_arrival_at' => $validated['expected_arrival_at'],
                'current_status' => 'CREATED',
                'maritime_notes' => $validated['maritime_notes'] ?? null,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            foreach ($validated['items'] ?? [] as $item) {
                $itemName = trim((string) ($item['item_name'] ?? ''));

                if ($itemName === '') {
                    continue;
                }

                $shipment->items()->create([
                    'item_name' => $itemName,
                    'description' => $item['description'] ?? null,
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'unit_weight_kg' => $item['unit_weight_kg'] ?? null,
                    'unit_volume_m3' => $item['unit_volume_m3'] ?? null,
                ]);
            }

            $auditLogService->record(
                $request,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                null,
                [
                    'shipment_number' => $shipment->shipment_number,
                    'customer_id' => $shipment->customer_id,
                    'carrier_id' => $shipment->carrier_id,
                    'current_status' => $shipment->current_status,
                ]
            );

            // Notifikasi otomatis untuk customer.
            $notificationService->send(
                $shipment->customer,
                $shipment,
                'SHIPMENT_CREATED',
                'Shipment baru telah dibuat',
                'Shipment ' . $shipment->shipment_number . ' telah dibuat dan menunggu proses berikutnya.',
                [
                    'shipment_number' => $shipment->shipment_number,
                    'current_status' => $shipment->current_status,
                ]
            );

            // Notifikasi untuk admin aktif selain pengguna pembuat.
            $admins = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $request->user()->id)
                ->get();

            foreach ($admins as $admin) {
                $notificationService->send(
                    $admin,
                    $shipment,
                    'SHIPMENT_CREATED',
                    'Shipment baru dibuat',
                    'Shipment ' . $shipment->shipment_number . ' telah dibuat untuk customer ' . $shipment->customer->name . '.',
                    [
                        'shipment_number' => $shipment->shipment_number,
                        'customer_id' => $shipment->customer_id,
                        'current_status' => $shipment->current_status,
                    ]
                );
            }        });

        AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());

        return redirect()
            ->route('shipments.index')
            ->with('success', __('shipments.success.created', ['number' => $shipmentNumber]));
    }

    /**
     * Menampilkan detail satu shipment.
     */
    public function show(
        Request $request,
        Shipment $shipment,
        ShipmentMapService $shipmentMapService,
        ExternalWeatherService $externalWeatherService,
        AisService $aisService
    ): View
    {
        $user = $request->user();

        abort_unless($user->can('view', $shipment), 403, __('shipments.errors.forbidden'));

        // Mengambil informasi shipment beserta relasinya.
        $shipment->load([
            'customer',
            'operator',
            'carrier',
            'vessel',
            'voyage.originPort',
            'voyage.destinationPort',
            'voyage.stops.port',
            'containers',
            'manifests',
            'originLocation',
            'destinationLocation',
            'creator',
            'updater',
            'items',
            'trackingEvents.location',
            'exceptions',
        ]);

        $operators = $user->isAdmin()
            ? User::query()
                ->where('role', 'operator')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $maritimeWeather = $externalWeatherService->getMaritimeWeatherForShipment($shipment);
        $weather = $maritimeWeather['destination'];
        $aisStatus = $shipment->vessel
            ? $aisService->getVesselStatus($shipment->vessel, $shipment->voyage, false)
            : null;

        return view('shipments.show', [
            'shipment' => $shipment,
            'operators' => $operators,
            'mapData' => $shipmentMapService->buildOne($shipment),
            'weather' => $weather,
            'maritimeWeather' => $maritimeWeather,
            'aisStatus' => $aisStatus,
        ]);
    }

    public function edit(Request $request, Shipment $shipment): View
    {
        abort_unless($request->user()->can('update', $shipment), 403, __('shipments.errors.forbidden'));

        return view('shipments.edit', [
            'shipment' => $shipment,
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'vessels' => Vessel::where('is_active', true)->orderBy('name')->get(['id', 'name', 'imo_number']),
            'voyages' => Voyage::latest('scheduled_departure_at')->limit(40)->get(['id', 'voyage_number']),
        ]);
    }

    public function update(
        Request $request,
        Shipment $shipment,
        AuditLogService $auditLogService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): RedirectResponse {
        abort_unless($request->user()->can('update', $shipment), 403, __('shipments.errors.forbidden'));

        $validated = $request->validate([
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'vessel_id' => ['nullable', Rule::exists('vessels', 'id')->where('is_active', true)],
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')],
            'bill_of_lading_number' => ['nullable', 'string', 'max:60'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'incoterms' => ['nullable', Rule::in(['FOB', 'CIF', 'CFR', 'EXW', 'DDP', 'DAP'])],
            'shipping_mode' => ['nullable', Rule::in(['FCL', 'LCL', 'BULK', 'RORO'])],
            'total_weight_kg' => ['nullable', 'numeric', 'min:0.001'],
            'total_volume_m3' => ['nullable', 'numeric', 'min:0.001'],
            'expected_departure_at' => ['required', 'date'],
            'expected_arrival_at' => ['required', 'date', 'after:expected_departure_at'],
            'maritime_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $old = $shipment->only(array_keys($validated));
        $shipment->fill($validated);
        $shipment->updated_by = $request->user()->id;
        $shipment->save();

        $auditLogService->record($request, 'SHIPMENT_UPDATED', 'Shipment', $shipment->id, $old, $shipment->only(array_keys($validated)));
        AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());

        return redirect()->route('shipments.show', $shipment)->with('success', __('shipments.success.updated'));
    }

    public function cancel(
        Request $request,
        Shipment $shipment,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): RedirectResponse {
        abort_unless($request->user()->can('cancel', $shipment), 403, __('shipments.errors.forbidden'));

        if ($shipment->current_status === 'DELIVERED') {
            return redirect()->route('shipments.show', $shipment)->withErrors(['shipment' => __('maritime.shipment_fields.cannot_cancel_delivered')]);
        }

        if ($shipment->current_status !== 'CANCELLED') {
            $oldStatus = $shipment->current_status;
            $shipment->current_status = 'CANCELLED';
            $shipment->updated_by = $request->user()->id;
            $shipment->save();

            $auditLogService->record($request, 'SHIPMENT_CANCELLED', 'Shipment', $shipment->id, ['current_status' => $oldStatus], ['current_status' => 'CANCELLED']);

            if ($shipment->customer) {
                $notificationService->send(
                    $shipment->customer,
                    $shipment,
                    'SHIPMENT_CANCELLED',
                    'Pengiriman dibatalkan',
                    "Pengiriman {$shipment->shipment_number} telah dibatalkan oleh administrator.",
                    ['shipment_number' => $shipment->shipment_number]
                );
            }

            AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());
        }

        return redirect()->route('shipments.show', $shipment)->with('success', __('maritime.shipment_fields.cancelled_success'));
    }
}
