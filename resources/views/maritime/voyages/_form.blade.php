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
        <label for="voyage_number">{{ __('maritime.voyages.voyage_number') }} *</label>
        <input id="voyage_number" name="voyage_number" type="text" class="ct-input" required value="{{ old('voyage_number', $voyage->voyage_number ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="service_lane">{{ __('maritime.voyages.service_lane') }}</label>
        <input id="service_lane" name="service_lane" type="text" class="ct-input" value="{{ old('service_lane', $voyage->service_lane ?? 'Indonesia Nusantara Corridor') }}">
    </div>

    <div class="ct-field">
        <label for="vessel_id">{{ __('maritime.voyages.vessel') }} *</label>
        <select id="vessel_id" name="vessel_id" class="ct-select" required>
            @foreach ($vessels as $v)
                <option value="{{ $v->id }}" @selected((string) old('vessel_id', $voyage->vessel_id ?? '') === (string) $v->id)>{{ $v->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="carrier_id">{{ __('maritime.voyages.carrier') }} *</label>
        <select id="carrier_id" name="carrier_id" class="ct-select" required>
            @foreach ($carriers as $c)
                <option value="{{ $c->id }}" @selected((string) old('carrier_id', $voyage->carrier_id ?? '') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="origin_port_id">{{ __('maritime.voyages.origin_port') }} *</label>
        <select id="origin_port_id" name="origin_port_id" class="ct-select" required>
            @foreach ($ports as $p)
                <option value="{{ $p->id }}" @selected((string) old('origin_port_id', $voyage->origin_port_id ?? '') === (string) $p->id)>
                    {{ $p->name }} ({{ $p->city }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="destination_port_id">{{ __('maritime.voyages.destination_port') }} *</label>
        <select id="destination_port_id" name="destination_port_id" class="ct-select" required>
            @foreach ($ports as $p)
                <option value="{{ $p->id }}" @selected((string) old('destination_port_id', $voyage->destination_port_id ?? '') === (string) $p->id)>
                    {{ $p->name }} ({{ $p->city }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="scheduled_departure_at">{{ __('maritime.voyages.scheduled_departure') }} *</label>
        <input id="scheduled_departure_at" name="scheduled_departure_at" type="datetime-local" class="ct-input" required
               value="{{ old('scheduled_departure_at', isset($voyage) && $voyage->scheduled_departure_at ? $voyage->scheduled_departure_at->format('Y-m-d\TH:i') : '') }}">
    </div>

    <div class="ct-field">
        <label for="scheduled_arrival_at">{{ __('maritime.voyages.scheduled_arrival') }} *</label>
        <input id="scheduled_arrival_at" name="scheduled_arrival_at" type="datetime-local" class="ct-input" required
               value="{{ old('scheduled_arrival_at', isset($voyage) && $voyage->scheduled_arrival_at ? $voyage->scheduled_arrival_at->format('Y-m-d\TH:i') : '') }}">
    </div>

    <div class="ct-field">
        <label for="status">{{ __('maritime.common.status') }} *</label>
        <select id="status" name="status" class="ct-select" required>
            @foreach ($statuses as $st)
                <option value="{{ $st }}" @selected(old('status', $voyage->status ?? 'SCHEDULED') === $st)>{{ __('maritime.voyages.statuses.' . $st) }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field ct-field-full">
        <label for="transit_port_ids">{{ __('maritime.voyages.transit_ports') }}</label>
        @php
            $selectedStops = old('transit_port_ids', isset($voyage) ? $voyage->stops->where('stop_type', 'TRANSIT')->pluck('port_id')->all() : []);
        @endphp
        <select id="transit_port_ids" name="transit_port_ids[]" class="ct-select" multiple style="min-height:110px;">
            @foreach ($ports as $p)
                <option value="{{ $p->id }}" @selected(in_array($p->id, array_map('intval', (array) $selectedStops), true))>
                    {{ $p->name }} ({{ $p->city }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="ct-field ct-field-full">
        <label for="notes">{{ __('maritime.vessels.notes') }}</label>
        <textarea id="notes" name="notes" rows="2" class="ct-textarea">{{ old('notes', $voyage->notes ?? '') }}</textarea>
    </div>
</div>
