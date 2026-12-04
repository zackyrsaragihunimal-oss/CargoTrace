@extends('layouts.app')

@section('title', __('maritime.shipment_fields.edit_title'))
@section('header', __('maritime.shipment_fields.edit_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ $shipment->shipment_number }}</span>
            <h1 class="ct-m-title">{{ __('maritime.shipment_fields.edit_title') }}</h1>
        </div>
        <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
    </div>

    <div class="ct-m-card">
        @if ($errors->any())
            <div class="ct-alert ct-alert-error">
                <ul style="margin:0; padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('shipments.update', $shipment) }}">
            @csrf
            @method('PUT')
            <div class="ct-m-form-grid">
                <div class="ct-field">
                    <label for="carrier_id">{{ __('shipments.carrier') }} *</label>
                    <select id="carrier_id" name="carrier_id" class="ct-select" required>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected((string) old('carrier_id', $shipment->carrier_id) === (string) $carrier->id)>{{ $carrier->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="vessel_id">{{ __('maritime.shipment_fields.vessel') }}</label>
                    <select id="vessel_id" name="vessel_id" class="ct-select">
                        <option value="">-- {{ __('maritime.common.all') }} --</option>
                        @foreach ($vessels as $v)
                            <option value="{{ $v->id }}" @selected((string) old('vessel_id', $shipment->vessel_id) === (string) $v->id)>{{ $v->name }} ({{ $v->imo_number }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="voyage_id">{{ __('maritime.shipment_fields.voyage') }}</label>
                    <select id="voyage_id" name="voyage_id" class="ct-select">
                        <option value="">-- {{ __('maritime.common.all') }} --</option>
                        @foreach ($voyages as $v)
                            <option value="{{ $v->id }}" @selected((string) old('voyage_id', $shipment->voyage_id) === (string) $v->id)>{{ $v->voyage_number }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="bill_of_lading_number">{{ __('maritime.shipment_fields.bill_of_lading') }}</label>
                    <input id="bill_of_lading_number" name="bill_of_lading_number" type="text" class="ct-input" value="{{ old('bill_of_lading_number', $shipment->bill_of_lading_number) }}">
                </div>

                <div class="ct-field">
                    <label for="cargo_type">{{ __('shipments.cargo_type') }} *</label>
                    <input id="cargo_type" name="cargo_type" type="text" class="ct-input" required value="{{ old('cargo_type', $shipment->cargo_type) }}">
                </div>

                <div class="ct-field">
                    <label for="shipping_mode">{{ __('maritime.shipment_fields.shipping_mode') }}</label>
                    <select id="shipping_mode" name="shipping_mode" class="ct-select">
                        @foreach (['FCL', 'LCL', 'BULK', 'RORO'] as $mode)
                            <option value="{{ $mode }}" @selected(old('shipping_mode', $shipment->shipping_mode ?? 'FCL') === $mode)>{{ $mode }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="incoterms">{{ __('maritime.shipment_fields.incoterms') }}</label>
                    <select id="incoterms" name="incoterms" class="ct-select">
                        <option value="">--</option>
                        @foreach (['FOB', 'CIF', 'CFR', 'EXW', 'DDP', 'DAP'] as $inc)
                            <option value="{{ $inc }}" @selected(old('incoterms', $shipment->incoterms) === $inc)>{{ $inc }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="total_weight_kg">{{ __('shipments.total_weight') }}</label>
                    <input id="total_weight_kg" name="total_weight_kg" type="number" step="0.001" min="0.001" class="ct-input" value="{{ old('total_weight_kg', $shipment->total_weight_kg) }}">
                </div>

                <div class="ct-field">
                    <label for="total_volume_m3">{{ __('shipments.total_volume') }}</label>
                    <input id="total_volume_m3" name="total_volume_m3" type="number" step="0.001" min="0.001" class="ct-input" value="{{ old('total_volume_m3', $shipment->total_volume_m3) }}">
                </div>

                <div class="ct-field">
                    <label for="expected_departure_at">{{ __('shipments.departure_schedule') }} *</label>
                    <input id="expected_departure_at" name="expected_departure_at" type="datetime-local" class="ct-input" required value="{{ old('expected_departure_at', $shipment->expected_departure_at?->format('Y-m-d\TH:i')) }}">
                </div>

                <div class="ct-field">
                    <label for="expected_arrival_at">{{ __('shipments.arrival_schedule') }} *</label>
                    <input id="expected_arrival_at" name="expected_arrival_at" type="datetime-local" class="ct-input" required value="{{ old('expected_arrival_at', $shipment->expected_arrival_at?->format('Y-m-d\TH:i')) }}">
                </div>

                <div class="ct-field ct-field-full">
                    <label for="maritime_notes">{{ __('maritime.vessels.notes') }}</label>
                    <textarea id="maritime_notes" name="maritime_notes" rows="2" class="ct-textarea">{{ old('maritime_notes', $shipment->maritime_notes) }}</textarea>
                </div>
            </div>

            <div class="ct-m-actions" style="margin-top:20px; justify-content:flex-end;">
                <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn ct-btn-outline">{{ __('app.cancel') }}</a>
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.common.update') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
