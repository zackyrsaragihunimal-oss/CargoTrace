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
        <label for="container_number">{{ __('maritime.containers.container_number') }} *</label>
        <input id="container_number" name="container_number" type="text" class="ct-input" required value="{{ old('container_number', $container->container_number ?? '') }}" placeholder="CTMU1234567">
    </div>

    <div class="ct-field">
        <label for="size_type">{{ __('maritime.containers.size_type') }} *</label>
        <select id="size_type" name="size_type" class="ct-select" required>
            @foreach ($sizeTypes as $st)
                <option value="{{ $st }}" @selected(old('size_type', $container->size_type ?? '40HC') === $st)>{{ $st }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="shipment_id">{{ __('maritime.containers.shipment') }}</label>
        <select id="shipment_id" name="shipment_id" class="ct-select">
            <option value="">-- {{ __('maritime.common.all') }} --</option>
            @foreach ($shipments as $s)
                <option value="{{ $s->id }}" @selected((string) old('shipment_id', $container->shipment_id ?? ($prefillShipmentId ?? '')) === (string) $s->id)>
                    {{ $s->shipment_number }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="voyage_id">{{ __('maritime.containers.voyage') }}</label>
        <select id="voyage_id" name="voyage_id" class="ct-select">
            <option value="">-- {{ __('maritime.common.all') }} --</option>
            @foreach ($voyages as $v)
                <option value="{{ $v->id }}" @selected((string) old('voyage_id', $container->voyage_id ?? '') === (string) $v->id)>{{ $v->voyage_number }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="seal_number">{{ __('maritime.containers.seal_number') }}</label>
        <input id="seal_number" name="seal_number" type="text" class="ct-input" value="{{ old('seal_number', $container->seal_number ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="cargo_weight_kg">{{ __('maritime.containers.cargo_weight_kg') }}</label>
        <input id="cargo_weight_kg" name="cargo_weight_kg" type="number" step="0.01" min="0" class="ct-input" value="{{ old('cargo_weight_kg', $container->cargo_weight_kg ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="tare_weight_kg">{{ __('maritime.containers.tare_weight_kg') }}</label>
        <input id="tare_weight_kg" name="tare_weight_kg" type="number" step="0.01" min="0" class="ct-input" value="{{ old('tare_weight_kg', $container->tare_weight_kg ?? '3800') }}">
    </div>

    <div class="ct-field">
        <label for="max_payload_kg">{{ __('maritime.containers.max_payload_kg') }}</label>
        <input id="max_payload_kg" name="max_payload_kg" type="number" step="0.01" min="0" class="ct-input" value="{{ old('max_payload_kg', $container->max_payload_kg ?? '26680') }}">
    </div>

    <div class="ct-field">
        <label for="volume_cbm">{{ __('maritime.containers.volume_cbm') }}</label>
        <input id="volume_cbm" name="volume_cbm" type="number" step="0.001" min="0" class="ct-input" value="{{ old('volume_cbm', $container->volume_cbm ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="temperature_c">{{ __('maritime.containers.temperature_c') }}</label>
        <input id="temperature_c" name="temperature_c" type="number" step="0.1" class="ct-input" value="{{ old('temperature_c', $container->temperature_c ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="status">{{ __('maritime.common.status') }} *</label>
        <select id="status" name="status" class="ct-select" required>
            @foreach ($statuses as $st)
                <option value="{{ $st }}" @selected(old('status', $container->status ?? 'STUFFED') === $st)>{{ __('maritime.containers.statuses.' . $st) }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field" style="display:flex; gap:18px; align-items:center; padding-top:24px;">
        <label style="display:inline-flex; gap:7px; align-items:center; margin:0;">
            <input type="checkbox" name="is_reefer" value="1" @checked(old('is_reefer', $container->is_reefer ?? false))>
            {{ __('maritime.containers.is_reefer') }}
        </label>
        <label style="display:inline-flex; gap:7px; align-items:center; margin:0;">
            <input type="checkbox" name="is_hazmat" value="1" @checked(old('is_hazmat', $container->is_hazmat ?? false))>
            {{ __('maritime.containers.is_hazmat') }}
        </label>
    </div>
</div>
