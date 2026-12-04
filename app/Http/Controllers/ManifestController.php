<?php

namespace App\Http\Controllers;

use App\Models\Manifest;
use App\Models\Shipment;
use App\Models\Voyage;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManifestController extends Controller
{
    public const CUSTOMS_STATUSES = ['DRAFT', 'SUBMITTED', 'CLEARED', 'HOLD'];

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Manifest::query()
            ->with(['shipment:id,shipment_number,customer_id,operator_id', 'voyage:id,voyage_number'])
            ->whereHas('shipment', fn ($sq) => $sq->visibleTo($user));

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('manifest_number', 'like', "%{$search}%")
                    ->orWhere('bill_of_lading_number', 'like', "%{$search}%")
                    ->orWhere('shipper_name', 'like', "%{$search}%")
                    ->orWhere('consignee_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('customs_status')) {
            $query->where('customs_status', $request->input('customs_status'));
        }

        return view('maritime.manifests.index', [
            'manifests' => $query->latest()->paginate(12)->withQueryString(),
            'customsStatuses' => self::CUSTOMS_STATUSES,
            'filters' => $request->only(['search', 'customs_status']),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('create', Manifest::class), 403, __('maritime.common.forbidden'));

        return view('maritime.manifests.create', [
            'shipments' => Shipment::query()->visibleTo($request->user())->latest()->limit(60)->get(['id', 'shipment_number', 'voyage_id', 'bill_of_lading_number']),
            'voyages' => Voyage::latest('scheduled_departure_at')->limit(40)->get(['id', 'voyage_number']),
            'customsStatuses' => self::CUSTOMS_STATUSES,
            'prefillShipmentId' => $request->integer('shipment_id') ?: null,
        ]);
    }

    public function store(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('create', Manifest::class), 403, __('maritime.common.forbidden'));

        $validated = $this->validateManifest($request);
        $shipment = Shipment::findOrFail($validated['shipment_id']);
        abort_unless($user->isAdmin() || $user->can('updateTracking', $shipment), 403, __('maritime.common.forbidden'));

        $manifest = Manifest::create([
            ...$validated,
            'voyage_id' => $validated['voyage_id'] ?? $shipment->voyage_id,
            'created_by' => $user->id,
        ]);

        $auditLogService->record($request, 'MANIFEST_CREATED', 'Manifest', $manifest->id, null, [
            'manifest_number' => $manifest->manifest_number,
            'shipment_id' => $manifest->shipment_id,
            'customs_status' => $manifest->customs_status,
        ]);

        return redirect()->route('manifests.show', $manifest)->with('success', __('maritime.manifests.created'));
    }

    public function show(Request $request, Manifest $manifest): View
    {
        abort_unless($request->user()->can('view', $manifest), 403, __('maritime.common.forbidden'));

        $manifest->load([
            'shipment.originLocation',
            'shipment.destinationLocation',
            'shipment.containers',
            'voyage.vessel',
            'creator:id,name',
            'items',
        ]);

        return view('maritime.manifests.show', [
            'manifest' => $manifest,
        ]);
    }

    public function edit(Request $request, Manifest $manifest): View
    {
        abort_unless($request->user()->can('update', $manifest), 403, __('maritime.common.forbidden'));

        return view('maritime.manifests.edit', [
            'manifest' => $manifest,
            'shipments' => Shipment::query()->visibleTo($request->user())->latest()->limit(60)->get(['id', 'shipment_number', 'voyage_id', 'bill_of_lading_number']),
            'voyages' => Voyage::latest('scheduled_departure_at')->limit(40)->get(['id', 'voyage_number']),
            'customsStatuses' => self::CUSTOMS_STATUSES,
        ]);
    }

    public function update(Request $request, Manifest $manifest, AuditLogService $auditLogService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('update', $manifest), 403, __('maritime.common.forbidden'));

        $validated = $this->validateManifest($request, $manifest);
        $shipment = Shipment::findOrFail($validated['shipment_id']);
        abort_unless($user->isAdmin() || $user->can('updateTracking', $shipment), 403, __('maritime.common.forbidden'));

        $old = ['customs_status' => $manifest->customs_status];
        $manifest->update($validated);

        $auditLogService->record($request, 'MANIFEST_UPDATED', 'Manifest', $manifest->id, $old, [
            'customs_status' => $manifest->customs_status,
        ]);

        return redirect()->route('manifests.show', $manifest)->with('success', __('maritime.manifests.updated'));
    }

    public function destroy(Request $request, Manifest $manifest, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('delete', $manifest), 403, __('maritime.common.forbidden'));

        $id = $manifest->id;
        $num = $manifest->manifest_number;
        $manifest->delete();

        $auditLogService->record($request, 'MANIFEST_DELETED', 'Manifest', $id, ['manifest_number' => $num], null);

        return redirect()->route('manifests.index')->with('success', __('maritime.manifests.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateManifest(Request $request, ?Manifest $manifest = null): array
    {
        $validated = $request->validate([
            'manifest_number' => ['required', 'string', 'max:60', Rule::unique('manifests', 'manifest_number')->ignore($manifest?->id)],
            'shipment_id' => ['required', Rule::exists('shipments', 'id')],
            'voyage_id' => ['nullable', Rule::exists('voyages', 'id')],
            'bill_of_lading_number' => ['nullable', 'string', 'max:60'],
            'shipper_name' => ['nullable', 'string', 'max:150'],
            'consignee_name' => ['nullable', 'string', 'max:150'],
            'notify_party' => ['nullable', 'string', 'max:150'],
            'customs_status' => ['required', Rule::in(self::CUSTOMS_STATUSES)],
            'total_packages' => ['required', 'integer', 'min:0'],
            'gross_weight_kg' => ['required', 'numeric', 'min:0'],
            'total_volume_cbm' => ['required', 'numeric', 'min:0'],
            'issued_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['manifest_number'] = strtoupper(trim($validated['manifest_number']));

        return $validated;
    }
}
