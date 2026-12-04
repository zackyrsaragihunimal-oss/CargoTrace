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
        <label for="name">{{ __('maritime.ports.name') }} *</label>
        <input id="name" name="name" type="text" class="ct-input" required value="{{ old('name', $port->name ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="code">{{ __('maritime.ports.code') }}</label>
        <input id="code" name="code" type="text" class="ct-input" value="{{ old('code', $port->code ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="unlocode">{{ __('maritime.ports.unlocode') }}</label>
        <input id="unlocode" name="unlocode" type="text" maxlength="10" class="ct-input" value="{{ old('unlocode', $port->unlocode ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="location_type">{{ __('maritime.ports.location_type') }} *</label>
        <select id="location_type" name="location_type" class="ct-select" required>
            @foreach (['PORT', 'HUB', 'WAREHOUSE', 'OFFICE'] as $lt)
                <option value="{{ $lt }}" @selected(old('location_type', $port->location_type ?? 'PORT') === $lt)>{{ $lt }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="port_category">{{ __('maritime.ports.port_category') }}</label>
        <select id="port_category" name="port_category" class="ct-select">
            <option value="">-- {{ __('maritime.common.all') }} --</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(old('port_category', $port->port_category ?? '') === $cat)>
                    {{ __('maritime.ports.categories.' . $cat) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="city">{{ __('maritime.ports.city') }} *</label>
        <input id="city" name="city" type="text" class="ct-input" required value="{{ old('city', $port->city ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="state_province">{{ __('maritime.ports.state_province') }}</label>
        <input id="state_province" name="state_province" type="text" class="ct-input" value="{{ old('state_province', $port->state_province ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="country">{{ __('maritime.ports.country') }} *</label>
        <input id="country" name="country" type="text" class="ct-input" required value="{{ old('country', $port->country ?? 'Indonesia') }}">
    </div>

    <div class="ct-field">
        <label for="country_code">{{ __('maritime.ports.country_code') }}</label>
        <input id="country_code" name="country_code" type="text" maxlength="2" class="ct-input" value="{{ old('country_code', $port->country_code ?? 'ID') }}">
    </div>

    <div class="ct-field">
        <label for="latitude">{{ __('maritime.ports.latitude') }}</label>
        <input id="latitude" name="latitude" type="number" step="0.000001" class="ct-input" value="{{ old('latitude', $port->latitude ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="longitude">{{ __('maritime.ports.longitude') }}</label>
        <input id="longitude" name="longitude" type="number" step="0.000001" class="ct-input" value="{{ old('longitude', $port->longitude ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="berth_count">{{ __('maritime.ports.berth_count') }}</label>
        <input id="berth_count" name="berth_count" type="number" min="1" class="ct-input" value="{{ old('berth_count', $port->berth_count ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="max_draft_meters">{{ __('maritime.ports.max_draft_meters') }}</label>
        <input id="max_draft_meters" name="max_draft_meters" type="number" step="0.1" min="1" class="ct-input" value="{{ old('max_draft_meters', $port->max_draft_meters ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="timezone">{{ __('maritime.ports.timezone') }}</label>
        <input id="timezone" name="timezone" type="text" class="ct-input" value="{{ old('timezone', $port->timezone ?? 'Asia/Jakarta') }}">
    </div>
</div>
