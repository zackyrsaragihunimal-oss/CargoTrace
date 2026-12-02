<?php

namespace App\Http\Controllers;

use App\Events\AdminDashboardStatsUpdated;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Services\AdminDashboardStatsService;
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
            ->orderBy('name')
            ->get();

        return view('shipments.create', [
            'customers' => $customers,
            'carriers' => $carriers,
            'locations' => $locations,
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
            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $validated['customer_id'],
                'carrier_id' => $validated['carrier_id'],
                'origin_location_id' => $validated['origin_location_id'],
                'destination_location_id' => $validated['destination_location_id'],
                'cargo_type' => $validated['cargo_type'],
                'total_weight_kg' => $validated['total_weight_kg'] ?? null,
                'total_volume_m3' => $validated['total_volume_m3'] ?? null,
                'expected_departure_at' => $validated['expected_departure_at'],
                'expected_arrival_at' => $validated['expected_arrival_at'],
                'estimated_arrival_at' => $validated['expected_arrival_at'],
                'current_status' => 'CREATED',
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
        ExternalWeatherService $externalWeatherService
    ): View
    {
        $user = $request->user();

        abort_unless($user->can('view', $shipment), 403, __('shipments.errors.forbidden'));

        // Mengambil informasi shipment beserta relasinya.
        $shipment->load([
            'customer',
            'operator',
            'carrier',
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

        $weather = $externalWeatherService->getConditionsForCoordinates(
            $shipment->destinationLocation?->latitude !== null
                ? (float) $shipment->destinationLocation->latitude
                : null,
            $shipment->destinationLocation?->longitude !== null
                ? (float) $shipment->destinationLocation->longitude
                : null,
            $shipment->destinationLocation?->city
        );

        return view('shipments.show', [
            'shipment' => $shipment,
            'operators' => $operators,
            'mapData' => $shipmentMapService->buildOne($shipment),
            'weather' => $weather,
        ]);
    }
}
