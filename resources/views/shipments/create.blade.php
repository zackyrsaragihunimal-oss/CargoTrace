@extends('layouts.app')

@section('title', __('shipments.create_title'))
@section('header', __('shipments.create_title'))

@section('content')
<div class="ct-m-page" style="max-width:1100px;">
    <x-ui.page-header
        :eyebrow="__('shipments.registration')"
        :title="__('shipments.create_title')"
        :subtitle="__('shipments.create_description')"
    >
        <x-slot:actions>
            <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('shipments.back_to_list') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="ct-alert ct-alert-info">
        <strong>{{ __('shipments.registration') }}</strong> &mdash; {{ __('shipments.registration_hint') }}
    </div>

    <x-ui.flash-alerts />

    <form action="{{ route('shipments.store') }}" method="POST">
        @csrf

        <section class="ct-m-card">
            <div class="ct-m-card-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="ct-section-badge">01</span>
                    <div>
                        <h3>{{ __('shipments.main_information') }}</h3>
                        <p>{{ __('shipments.main_information_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="ct-m-form-grid">
                <div class="ct-field">
                    <label for="customer_id">{{ __('shipments.customer') }} *</label>
                    <select name="customer_id" id="customer_id" class="ct-select" required>
                        <option value="">{{ __('shipments.choose_customer') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="carrier_id">{{ __('shipments.carrier') }} *</label>
                    <select name="carrier_id" id="carrier_id" class="ct-select" required>
                        <option value="">{{ __('shipments.choose_carrier') }}</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>
                                {{ $carrier->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('carrier_id')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field ct-field-full">
                    <label for="cargo_type">{{ __('shipments.cargo_type') }} *</label>
                    <input
                        type="text"
                        name="cargo_type"
                        id="cargo_type"
                        class="ct-input"
                        placeholder="{{ __('shipments.cargo_placeholder') }}"
                        value="{{ old('cargo_type') }}"
                        maxlength="100"
                        required
                    >
                    @error('cargo_type')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>

        <section class="ct-m-card">
            <div class="ct-m-card-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="ct-section-badge">02</span>
                    <div>
                        <h3>{{ __('shipments.route_title') }}</h3>
                        <p>{{ __('shipments.route_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="ct-m-form-grid">
                <div class="ct-field">
                    <label for="origin_location_id">{{ __('shipments.origin') }} *</label>
                    <select name="origin_location_id" id="origin_location_id" class="ct-select" required>
                        <option value="">{{ __('shipments.choose_origin') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('origin_location_id') == $location->id)>
                                {{ $location->name }} ({{ $location->city }})
                            </option>
                        @endforeach
                    </select>
                    @error('origin_location_id')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="destination_location_id">{{ __('shipments.destination') }} *</label>
                    <select name="destination_location_id" id="destination_location_id" class="ct-select" required>
                        <option value="">{{ __('shipments.choose_destination') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('destination_location_id') == $location->id)>
                                {{ $location->name }} ({{ $location->city }})
                            </option>
                        @endforeach
                    </select>
                    @error('destination_location_id')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="ct-alert ct-alert-info" style="margin-top:14px; margin-bottom:0;">
                <strong>{{ __('shipments.route_note_title') }}</strong> &mdash; {{ __('shipments.route_note') }}
            </div>
        </section>

        <section class="ct-m-card">
            <div class="ct-m-card-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="ct-section-badge">03</span>
                    <div>
                        <h3>{{ __('shipments.cargo_details') }}</h3>
                        <p>{{ __('shipments.cargo_details_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="ct-m-form-grid">
                <div class="ct-field">
                    <label for="total_weight_kg">{{ __('shipments.total_weight') }}</label>
                    <input
                        type="number"
                        name="total_weight_kg"
                        id="total_weight_kg"
                        class="ct-input"
                        placeholder="{{ __('shipments.example_weight') }}"
                        value="{{ old('total_weight_kg') }}"
                        min="0.001"
                        step="0.001"
                    >
                    <span class="ct-field-hint">{{ __('shipments.optional_weight') }}</span>
                    @error('total_weight_kg')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="total_volume_m3">{{ __('shipments.total_volume') }}</label>
                    <input
                        type="number"
                        name="total_volume_m3"
                        id="total_volume_m3"
                        class="ct-input"
                        placeholder="{{ __('shipments.example_volume') }}"
                        value="{{ old('total_volume_m3') }}"
                        min="0.001"
                        step="0.001"
                    >
                    <span class="ct-field-hint">{{ __('shipments.optional_volume') }}</span>
                    @error('total_volume_m3')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>

        <section class="ct-m-card">
            <div class="ct-m-card-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="ct-section-badge">04</span>
                    <div>
                        <h3>{{ __('shipments.schedule') }}</h3>
                        <p>{{ __('shipments.schedule_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="ct-m-form-grid">
                <div class="ct-field">
                    <label for="expected_departure_at">{{ __('shipments.departure_schedule') }} *</label>
                    <input
                        type="datetime-local"
                        name="expected_departure_at"
                        id="expected_departure_at"
                        class="ct-input"
                        value="{{ old('expected_departure_at') }}"
                        required
                    >
                    @error('expected_departure_at')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="expected_arrival_at">{{ __('shipments.arrival_schedule') }} *</label>
                    <input
                        type="datetime-local"
                        name="expected_arrival_at"
                        id="expected_arrival_at"
                        class="ct-input"
                        value="{{ old('expected_arrival_at') }}"
                        required
                    >
                    @error('expected_arrival_at')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>

        <section class="ct-m-card">
            <div class="ct-m-card-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="ct-section-badge">05</span>
                    <div>
                        <h3>{{ __('maritime.shipment_fields.maritime_section') }}</h3>
                        <p>{{ __('maritime.shipment_fields.maritime_hint') }}</p>
                    </div>
                </div>
            </div>

            <div class="ct-m-form-grid">
                <div class="ct-field">
                    <label for="vessel_id">{{ __('maritime.shipment_fields.vessel') }}</label>
                    <select id="vessel_id" name="vessel_id" class="ct-select">
                        <option value="">-- {{ __('maritime.common.all') }} --</option>
                        @foreach (($vessels ?? collect()) as $vessel)
                            <option value="{{ $vessel->id }}" @selected((string) old('vessel_id') === (string) $vessel->id)>
                                {{ $vessel->name }} ({{ $vessel->imo_number }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="voyage_id">{{ __('maritime.shipment_fields.voyage') }}</label>
                    <select id="voyage_id" name="voyage_id" class="ct-select">
                        <option value="">-- {{ __('maritime.common.all') }} --</option>
                        @foreach (($voyages ?? collect()) as $voyage)
                            <option value="{{ $voyage->id }}" @selected((string) old('voyage_id') === (string) $voyage->id)>
                                {{ $voyage->voyage_number }} ({{ $voyage->originPort?->city ?? '-' }} &rarr; {{ $voyage->destinationPort?->city ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="bill_of_lading_number">{{ __('maritime.shipment_fields.bill_of_lading') }}</label>
                    <input id="bill_of_lading_number" name="bill_of_lading_number" type="text" class="ct-input" value="{{ old('bill_of_lading_number') }}" placeholder="BL-CT-2026-001">
                </div>

                <div class="ct-field">
                    <label for="booking_reference">{{ __('maritime.shipment_fields.booking_reference') }}</label>
                    <input id="booking_reference" name="booking_reference" type="text" class="ct-input" value="{{ old('booking_reference') }}" placeholder="BK-MAR-2026-001">
                </div>

                <div class="ct-field">
                    <label for="shipping_mode">{{ __('maritime.shipment_fields.shipping_mode') }}</label>
                    <select id="shipping_mode" name="shipping_mode" class="ct-select">
                        @foreach (['FCL', 'LCL', 'BULK', 'RORO'] as $mode)
                            <option value="{{ $mode }}" @selected(old('shipping_mode', 'FCL') === $mode)>{{ $mode }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-field">
                    <label for="incoterms">{{ __('maritime.shipment_fields.incoterms') }}</label>
                    <select id="incoterms" name="incoterms" class="ct-select">
                        <option value="">--</option>
                        @foreach (['FOB', 'CIF', 'CFR', 'EXW', 'DDP', 'DAP'] as $inc)
                            <option value="{{ $inc }}" @selected(old('incoterms') === $inc)>{{ $inc }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="ct-m-card">
            <div class="ct-m-card-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="ct-section-badge">06</span>
                    <div>
                        <h3>{{ __('shipments.items_section_title') }}</h3>
                        <p>{{ __('shipments.items_section_hint') }}</p>
                    </div>
                </div>
                <button type="button" id="addCargoItemBtn" class="ct-btn ct-btn-sm ct-btn-outline">
                    <x-ui.icon name="plus" />
                    <span>{{ __('shipments.add_item') }}</span>
                </button>
            </div>

            <div id="cargoItemsContainer" style="display:flex; flex-direction:column; gap:12px;"></div>
        </section>

        <div class="ct-m-actions" style="justify-content:flex-end;">
            <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-outline">{{ __('shipments.cancel') }}</a>
            <button type="submit" class="ct-btn ct-btn-primary">
                <span>{{ __('shipments.save_shipment') }}</span>
                <x-ui.icon name="arrow-right" />
            </button>
        </div>
    </form>
</div>

<script>
(() => {
    const container = document.getElementById('cargoItemsContainer');
    const addBtn = document.getElementById('addCargoItemBtn');
    if (!container || !addBtn) return;

    let idx = 0;
    addBtn.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'ct-item-row';
        row.innerHTML = `
            <div class="ct-field">
                <label>{{ __('shipments.item_name') }}</label>
                <input type="text" name="items[${idx}][item_name]" class="ct-input" placeholder="{{ __('shipments.item_name_placeholder') }}" maxlength="150" required>
            </div>
            <div class="ct-field">
                <label>{{ __('shipments.item_description') }}</label>
                <input type="text" name="items[${idx}][description]" class="ct-input" placeholder="{{ __('shipments.item_description_placeholder') }}" maxlength="500">
            </div>
            <div class="ct-field">
                <label>{{ __('shipments.quantity') }}</label>
                <input type="number" name="items[${idx}][quantity]" class="ct-input" value="1" min="1">
            </div>
            <div class="ct-field">
                <label>{{ __('shipments.weight_per_unit') }}</label>
                <input type="number" name="items[${idx}][unit_weight_kg]" class="ct-input" min="0.001" step="0.001">
            </div>
            <div class="ct-field">
                <label>{{ __('shipments.volume_per_unit') }}</label>
                <input type="number" name="items[${idx}][unit_volume_m3]" class="ct-input" min="0.001" step="0.001">
            </div>
            <button type="button" class="ct-btn ct-btn-danger ct-btn-sm" onclick="this.parentElement.remove()">{{ __('shipments.remove_item') }}</button>
        `;
        container.appendChild(row);
        idx++;
    });
})();
</script>
@endsection
