<?php

namespace App\Http\Controllers\Api;

use App\Events\AdminDashboardStatsUpdated;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Voyage;
use App\Services\AdminDashboardStatsService;
use App\Services\AuditLogService;
use App\Services\ExternalWeatherService;
use App\Services\NotificationService;
use App\Services\ShipmentMapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShipmentApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Shipment::with([
            'customer:id,name,email',
            'operator:id,name,email',
            'carrier:id,code,name',
            'vessel:id,imo_number,name',
            'voyage:id,voyage_number,status',
            'originLocation:id,code,unlocode,name,city,country,latitude,longitude',
            'destinationLocation:id,code,unlocode,name,city,country,latitude,longitude',
        ])->visibleTo($user);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('current_status', $request->input('status'));
        }

        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->integer('carrier_id'));
        }

        if ($request->boolean('delayed')) {
            $query->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
                  ->whereRaw('COALESCE(estimated_arrival_at, expected_arrival_at) < ?', [now()]);
        }

        $perPage = min(50, max(1, $request->integer('per_page', 10)));

        return response()->json(
            $query->latest()->paginate($perPage)->withQueryString()
        );
    }

    public function store(
        Request $request,
        AuditLogService $auditLogService,
        NotificationService $notificationService,
        AdminDashboardStatsService $adminDashboardStatsService
    ): JsonResponse {
        $validated = $request->validate([
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true)],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'vessel_id' => ['nullable', Rule::exists('vessels', 'id')->where('is_active', true)],
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')],
            'origin_location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)],
            'destination_location_id' => ['required', 'different:origin_location_id', Rule::exists('locations', 'id')->where('is_active', true)],
            'operator_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'operator')->where('is_active', true)],
            'cargo_type' => ['required', 'string', 'max:100'],
            'incoterms' => ['nullable', Rule::in(['FOB', 'CIF', 'CFR', 'EXW', 'DDP', 'DAP'])],
            'shipping_mode' => ['nullable', Rule::in(['FCL', 'LCL', 'BULK', 'RORO'])],
            'bill_of_lading_number' => ['nullable', 'string', 'max:60'],
            'booking_reference' => ['nullable', 'string', 'max:60', 'unique:shipments,booking_reference'],
            'maritime_notes' => ['nullable', 'string', 'max:2000'],
            'total_weight_kg' => ['nullable', 'numeric', 'min:0.001'],
            'total_volume_m3' => ['nullable', 'numeric', 'min:0.001'],
            'expected_departure_at' => ['required', 'date'],
            'expected_arrival_at' => ['required', 'date', 'after:expected_departure_at'],
        ]);

        do {
            $shipmentNumber = 'CT-' . now()->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (Shipment::where('shipment_number', $shipmentNumber)->exists());

        $shipment = DB::transaction(function () use ($validated, $request, $shipmentNumber, $auditLogService, $notificationService) {
            $voyageId = $validated['voyage_id'] ?? null;
            $vesselId = $validated['vessel_id'] ?? null;

            if ($voyageId && ! $vesselId) {
                $vesselId = Voyage::whereKey($voyageId)->value('vessel_id');
            }

            $operatorId = $request->user()->isAdmin() && array_key_exists('operator_id', $validated)
                ? $validated['operator_id']
                : ($request->user()->isOperator() ? $request->user()->id : null);

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'booking_reference' => $validated['booking_reference'] ?? null,
                'bill_of_lading_number' => $validated['bill_of_lading_number'] ?? null,
                'customer_id' => $validated['customer_id'],
                'carrier_id' => $validated['carrier_id'],
                'voyage_id' => $voyageId,
                'vessel_id' => $vesselId,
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
                'operator_id' => $operatorId,
                'current_status' => 'CREATED',
                'maritime_notes' => $validated['maritime_notes'] ?? null,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            $auditLogService->record($request, 'SHIPMENT_CREATED', 'Shipment', $shipment->id, null, [
                'shipment_number' => $shipment->shipment_number,
                'customer_id' => $shipment->customer_id,
                'carrier_id' => $shipment->carrier_id,
                'current_status' => $shipment->current_status,
            ]);

            $notificationService->send($shipment->customer, $shipment, 'SHIPMENT_CREATED', 'Shipment baru telah dibuat', 'Shipment '.$shipment->shipment_number.' telah dibuat dan menunggu proses berikutnya.', [
                'shipment_number' => $shipment->shipment_number,
                'current_status' => $shipment->current_status,
            ]);

            $admins = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $request->user()->id)
                ->get();

            foreach ($admins as $admin) {
                $notificationService->send($admin, $shipment, 'SHIPMENT_CREATED', 'Shipment baru dibuat', 'Shipment '.$shipment->shipment_number.' telah dibuat untuk customer '.$shipment->customer->name.'.', [
                    'shipment_number' => $shipment->shipment_number,
                    'customer_id' => $shipment->customer_id,
                    'current_status' => $shipment->current_status,
                ]);
            }

            return $shipment;
        });

        AdminDashboardStatsUpdated::dispatch($adminDashboardStatsService->getStats());

        return response()->json([
            'message' => __('shipments.success.created', ['number' => $shipment->shipment_number]),
            'data' => $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation']),
        ], 201);
    }

    public function show(Request $request, Shipment $shipment, ShipmentMapService $shipmentMapService, ExternalWeatherService $externalWeatherService): JsonResponse
    {
        $user = $request->user();

        if (! $user->can('view', $shipment)) {
            return response()->json(['message' => __('shipments.errors.forbidden')], 403);
        }

        $shipment->load([
            'customer:id,name,email',
            'operator:id,name,email',
            'carrier:id,code,name',
            'vessel:id,imo_number,mmsi,name,vessel_type',
            'voyage.originPort',
            'voyage.destinationPort',
            'containers',
            'manifests',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents',
            'exceptions',
        ]);

        $weather = $externalWeatherService->getConditionsForCoordinates(
            $shipment->destinationLocation?->latitude !== null ? (float) $shipment->destinationLocation->latitude : null,
            $shipment->destinationLocation?->longitude !== null ? (float) $shipment->destinationLocation->longitude : null,
            $shipment->destinationLocation?->city
        );

        return response()->json([
            'data' => $shipment,
            'map' => $shipmentMapService->buildOne($shipment),
            'weather' => $weather,
        ]);
    }

    public function update(Request $request, Shipment $shipment, AuditLogService $auditLogService): JsonResponse
    {
        // Only admins may update shipment metadata via this endpoint
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => __('shipments.errors.forbidden')], 403);
        }

        $validated = $request->validate([
            'cargo_type' => ['sometimes', 'required', 'string', 'max:100'],
            'total_weight_kg' => ['nullable', 'numeric', 'min:0.001'],
            'total_volume_m3' => ['nullable', 'numeric', 'min:0.001'],
            'expected_departure_at' => ['sometimes', 'required', 'date'],
            'expected_arrival_at' => ['sometimes', 'required', 'date'],
        ]);

        $effectiveDeparture = $validated['expected_departure_at'] ?? $shipment->expected_departure_at?->toDateTimeString();
        $effectiveArrival = $validated['expected_arrival_at'] ?? $shipment->expected_arrival_at?->toDateTimeString();

        if ($effectiveDeparture !== null && $effectiveArrival !== null &&
            strtotime((string) $effectiveArrival) <= strtotime((string) $effectiveDeparture)) {
            return response()->json([
                'message' => __('shipments.validation.arrival_after'),
                'errors' => ['expected_arrival_at' => [__('shipments.validation.arrival_after')]],
            ], 422);
        }

        $oldValues = $shipment->only(array_keys($validated));
        $shipment->fill($validated);
        $shipment->updated_by = $request->user()->id;
        $shipment->save();

        $auditLogService->record(
            $request,
            'SHIPMENT_UPDATED',
            'Shipment',
            $shipment->id,
            $oldValues,
            $shipment->only(array_keys($validated))
        );

        return response()->json([
            'message' => __('shipments.success.updated'),
            'data' => $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation']),
        ], 200);
    }

    public function destroy(Request $request, Shipment $shipment, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->can('delete', $shipment), 403, __('shipments.errors.forbidden'));

        if ($shipment->trackingEvents()->exists() || $shipment->exceptions()->exists()) {
            return response()->json([
                'message' => __('shipments.errors.cannot_delete_with_history'),
            ], 422);
        }

        $oldValues = [
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
        ];

        $shipmentId = $shipment->id;
        $shipment->delete();

        $auditLogService->record(
            $request,
            'SHIPMENT_DELETED',
            'Shipment',
            $shipmentId,
            $oldValues,
            null
        );

        return response()->json([
            'message' => __('shipments.success.deleted'),
        ], 200);
    }

    /** Assign or change operator for a shipment (admin only). */
    public function assignOperator(
        Request $request,
        Shipment $shipment,
        AuditLogService $auditLogService
    ): JsonResponse {
        $user = $request->user();

        if (! $user->can('assignOperator', $shipment)) {
            return response()->json(['message' => __('shipments.errors.forbidden')], 403);
        }

        $validated = $request->validate([
            'operator_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', 'operator')->where('is_active', true),
            ],
        ]);

        $oldOperatorId = $shipment->operator_id !== null ? (int) $shipment->operator_id : null;
        $newOperatorId = isset($validated['operator_id']) && $validated['operator_id'] !== ''
            ? (int) $validated['operator_id']
            : null;

        $shipment = DB::transaction(function () use (
            $request,
            $shipment,
            $oldOperatorId,
            $newOperatorId,
            $auditLogService
        ) {
            if ($oldOperatorId !== $newOperatorId) {
                $shipment->operator_id = $newOperatorId;
                $shipment->updated_by = $request->user()->id;
                $shipment->save();

                $auditLogService->record(
                    $request,
                    'SHIPMENT_OPERATOR_ASSIGNED',
                    'Shipment',
                    $shipment->id,
                    ['operator_id' => $oldOperatorId],
                    ['operator_id' => $newOperatorId]
                );
            }

            return $shipment;
        });

        return response()->json([
            'message' => __('shipments.success.operator_assigned'),
            'data' => $shipment->load(['customer', 'operator', 'carrier', 'originLocation', 'destinationLocation']),
        ], 200);
    }
}
