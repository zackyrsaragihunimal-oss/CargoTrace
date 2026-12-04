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
        <label for="name">{{ __('maritime.vessels.name') }} *</label>
        <input id="name" name="name" type="text" class="ct-input" required value="{{ old('name', $vessel->name ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="imo_number">{{ __('maritime.vessels.imo_number') }} *</label>
        <input id="imo_number" name="imo_number" type="text" class="ct-input" required value="{{ old('imo_number', $vessel->imo_number ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="mmsi">{{ __('maritime.vessels.mmsi') }}</label>
        <input id="mmsi" name="mmsi" type="text" class="ct-input" value="{{ old('mmsi', $vessel->mmsi ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="call_sign">{{ __('maritime.vessels.call_sign') }}</label>
        <input id="call_sign" name="call_sign" type="text" class="ct-input" value="{{ old('call_sign', $vessel->call_sign ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="vessel_type">{{ __('maritime.vessels.vessel_type') }} *</label>
        <select id="vessel_type" name="vessel_type" class="ct-select" required>
            @foreach ($vesselTypes as $type)
                <option value="{{ $type }}" @selected(old('vessel_type', $vessel->vessel_type ?? 'CONTAINER_SHIP') === $type)>
                    {{ __('maritime.vessels.types.' . $type) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="carrier_id">{{ __('maritime.vessels.carrier') }}</label>
        <select id="carrier_id" name="carrier_id" class="ct-select">
            <option value="">-- {{ __('maritime.common.all') }} --</option>
            @foreach ($carriers as $carrier)
                <option value="{{ $carrier->id }}" @selected((string) old('carrier_id', $vessel->carrier_id ?? '') === (string) $carrier->id)>
                    {{ $carrier->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="flag_country">{{ __('maritime.vessels.flag_country') }}</label>
        <input id="flag_country" name="flag_country" type="text" class="ct-input" value="{{ old('flag_country', $vessel->flag_country ?? 'Indonesia') }}">
    </div>

    <div class="ct-field">
        <label for="flag_code">{{ __('maritime.vessels.flag_code') }}</label>
        <input id="flag_code" name="flag_code" type="text" maxlength="2" class="ct-input" value="{{ old('flag_code', $vessel->flag_code ?? 'ID') }}">
    </div>

    <div class="ct-field">
        <label for="capacity_teu">{{ __('maritime.vessels.capacity_teu') }}</label>
        <input id="capacity_teu" name="capacity_teu" type="number" min="1" class="ct-input" value="{{ old('capacity_teu', $vessel->capacity_teu ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="deadweight_tonnage">{{ __('maritime.vessels.deadweight_tonnage') }}</label>
        <input id="deadweight_tonnage" name="deadweight_tonnage" type="number" step="0.01" min="1" class="ct-input" value="{{ old('deadweight_tonnage', $vessel->deadweight_tonnage ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="service_speed_knots">{{ __('maritime.vessels.service_speed_knots') }}</label>
        <input id="service_speed_knots" name="service_speed_knots" type="number" step="0.1" min="1" class="ct-input" value="{{ old('service_speed_knots', $vessel->service_speed_knots ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="operational_status">{{ __('maritime.vessels.operational_status') }} *</label>
        <select id="operational_status" name="operational_status" class="ct-select" required>
            @foreach ($statuses as $st)
                <option value="{{ $st }}" @selected(old('operational_status', $vessel->operational_status ?? 'ACTIVE') === $st)>
                    {{ __('maritime.vessels.statuses.' . $st) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field ct-field-full">
        <label for="notes">{{ __('maritime.vessels.notes') }}</label>
        <textarea id="notes" name="notes" rows="3" class="ct-textarea">{{ old('notes', $vessel->notes ?? '') }}</textarea>
    </div>
</div>
