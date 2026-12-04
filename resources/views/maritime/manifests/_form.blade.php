@if ($errors->any())
    <div class="ct-alert ct-alert-error">
        <ul style="margin:0; padding-left:18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="ct-m-form-grid">
    <div class="ct-field">
        <label for="manifest_number">{{ __('maritime.manifests.manifest_number') }} *</label>
        <input id="manifest_number" name="manifest_number" type="text" class="ct-input" required value="{{ old('manifest_number', $manifest->manifest_number ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="bill_of_lading_number">{{ __('maritime.manifests.bill_of_lading_number') }}</label>
        <input id="bill_of_lading_number" name="bill_of_lading_number" type="text" class="ct-input" value="{{ old('bill_of_lading_number', $manifest->bill_of_lading_number ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="shipment_id">{{ __('maritime.manifests.shipment') }} *</label>
        <select id="shipment_id" name="shipment_id" class="ct-select" required>
            @foreach ($shipments as $s)
                <option value="{{ $s->id }}" @selected((string) old('shipment_id', $manifest->shipment_id ?? ($prefillShipmentId ?? '')) === (string) $s->id)>
                    {{ $s->shipment_number }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="voyage_id">{{ __('maritime.manifests.voyage') }}</label>
        <select id="voyage_id" name="voyage_id" class="ct-select">
            <option value="">-- {{ __('maritime.common.all') }} --</option>
            @foreach ($voyages as $v)
                <option value="{{ $v->id }}" @selected((string) old('voyage_id', $manifest->voyage_id ?? '') === (string) $v->id)>{{ $v->voyage_number }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="shipper_name">{{ __('maritime.manifests.shipper_name') }}</label>
        <input id="shipper_name" name="shipper_name" type="text" class="ct-input" value="{{ old('shipper_name', $manifest->shipper_name ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="consignee_name">{{ __('maritime.manifests.consignee_name') }}</label>
        <input id="consignee_name" name="consignee_name" type="text" class="ct-input" value="{{ old('consignee_name', $manifest->consignee_name ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="notify_party">{{ __('maritime.manifests.notify_party') }}</label>
        <input id="notify_party" name="notify_party" type="text" class="ct-input" value="{{ old('notify_party', $manifest->notify_party ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="customs_status">{{ __('maritime.manifests.customs_status') }} *</label>
        <select id="customs_status" name="customs_status" class="ct-select" required>
            @foreach ($customsStatuses as $st)
                <option value="{{ $st }}" @selected(old('customs_status', $manifest->customs_status ?? 'SUBMITTED') === $st)>{{ __('maritime.manifests.statuses.' . $st) }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="total_packages">{{ __('maritime.manifests.total_packages') }} *</label>
        <input id="total_packages" name="total_packages" type="number" min="0" class="ct-input" required value="{{ old('total_packages', $manifest->total_packages ?? 1) }}">
    </div>

    <div class="ct-field">
        <label for="gross_weight_kg">{{ __('maritime.manifests.gross_weight_kg') }} *</label>
        <input id="gross_weight_kg" name="gross_weight_kg" type="number" step="0.001" min="0" class="ct-input" required value="{{ old('gross_weight_kg', $manifest->gross_weight_kg ?? 0) }}">
    </div>

    <div class="ct-field">
        <label for="total_volume_cbm">{{ __('maritime.manifests.total_volume_cbm') }} *</label>
        <input id="total_volume_cbm" name="total_volume_cbm" type="number" step="0.001" min="0" class="ct-input" required value="{{ old('total_volume_cbm', $manifest->total_volume_cbm ?? 0) }}">
    </div>

    <div class="ct-field">
        <label for="issued_at">{{ __('maritime.manifests.issued_at') }}</label>
        <input id="issued_at" name="issued_at" type="datetime-local" class="ct-input"
               value="{{ old('issued_at', isset($manifest) && $manifest->issued_at ? $manifest->issued_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}">
    </div>

    <div class="ct-field ct-field-full">
        <label for="notes">{{ __('maritime.manifests.notes') }}</label>
        <textarea id="notes" name="notes" rows="2" class="ct-textarea">{{ old('notes', $manifest->notes ?? '') }}</textarea>
    </div>
</div>
