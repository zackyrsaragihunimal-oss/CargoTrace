@extends('layouts.app')

@section('title', __('shipments.create_title'))

@section('sidebar-menu')
    <a href="{{ route('shipments.index') }}" class="sidebar-link">
        <span>{{ __('shipments.menu') }}</span>
    </a>
@endsection

@section('content')
<style>
    .ct-create {
        width: 100%;
        max-width: 1100px;
        margin: 0 auto;
        color: #172033;
    }

    .ct-create-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 22px;
    }

    .ct-create-heading h1 {
        margin: 0 0 7px;
        color: #172b4d;
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -.4px;
    }

    .ct-create-heading p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.6;
    }

    .ct-create-back {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 40px;
        padding: 9px 14px;
        border: 1px solid #CBD9D0;
        border-radius: 8px;
        background: #fff;
        color: #287A57;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: background .2s ease;
    }

    .ct-create-back:hover {
        background: #E8F3EC;
    }

    .ct-create-intro {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 20px;
        margin-bottom: 18px;
        border: 1px solid #C9E3D3;
        border-radius: 12px;
        background: #E8F3EC;
    }

    .ct-create-intro-icon {
        display: grid;
        flex-shrink: 0;
        width: 42px;
        height: 42px;
        place-items: center;
        border-radius: 10px;
        background: #287A57;
        color: #fff;
        font-size: 20px;
        font-weight: 800;
    }

    .ct-create-intro strong {
        display: block;
        margin-bottom: 4px;
        color: #142B45;
        font-size: 13px;
    }

    .ct-create-intro p {
        margin: 0;
        color: #64748b;
        font-size: 11px;
        line-height: 1.6;
    }

    .ct-create-alert {
        padding: 14px 17px;
        margin-bottom: 18px;
        border: 1px solid #fecaca;
        border-radius: 9px;
        background: #fef2f2;
        color: #b91c1c;
        font-size: 12px;
    }

    .ct-create-alert strong {
        display: block;
        margin-bottom: 7px;
    }

    .ct-create-alert ul {
        margin: 0;
        padding-left: 20px;
        line-height: 1.8;
    }

    .ct-create-form {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .ct-create-card {
        padding: 22px;
        border: 1px solid #e5eaf1;
        border-radius: 12px;
        background: #fff;
    }

    .ct-create-section-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 16px;
        margin-bottom: 18px;
        border-bottom: 1px solid #edf0f5;
    }

    .ct-create-section-number {
        display: grid;
        flex-shrink: 0;
        width: 34px;
        height: 34px;
        place-items: center;
        border: 1px solid #C9E3D3;
        border-radius: 9px;
        background: #E8F3EC;
        color: #287A57;
        font-size: 12px;
        font-weight: 800;
    }

    .ct-create-section-heading h2 {
        margin: 0 0 4px;
        color: #172b4d;
        font-size: 14px;
        font-weight: 750;
    }

    .ct-create-section-heading p {
        margin: 0;
        color: #94a3b8;
        font-size: 10px;
    }

    .ct-create-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .ct-create-field {
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 8px;
    }

    .ct-create-field.full-width {
        grid-column: 1 / -1;
    }

    .ct-create-field label {
        color: #334155;
        font-size: 11px;
        font-weight: 700;
    }

    .ct-create-required {
        color: #dc2626;
    }

    .ct-create-control {
        box-sizing: border-box;
        width: 100%;
        min-height: 43px;
        padding: 10px 12px;
        border: 1px solid #dce3ed;
        border-radius: 8px;
        outline: none;
        background: #fff;
        color: #334155;
        font-family: inherit;
        font-size: 12px;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .ct-create-control:focus {
        border-color: #287A57;
        box-shadow: 0 0 0 3px rgba(40, 122, 87, .12);
    }

    .ct-create-control::placeholder {
        color: #a0aabc;
    }

    .ct-create-hint {
        color: #94a3b8;
        font-size: 10px;
        line-height: 1.5;
    }

    .ct-create-error {
        color: #dc2626;
        font-size: 10px;
        line-height: 1.5;
    }

    .ct-create-route-note {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 12px;
        margin-top: 17px;
        border: 1px solid #e0f2fe;
        border-radius: 8px;
        background: #f0f9ff;
        color: #475569;
        font-size: 10px;
        line-height: 1.6;
    }

    .ct-create-route-note strong {
        color: #0369a1;
    }

    .ct-create-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        padding-top: 3px;
    }

    .ct-create-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 10px 18px;
        border: 1px solid transparent;
        border-radius: 8px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 750;
        text-decoration: none;
        cursor: pointer;
        transition: background .2s ease, border-color .2s ease;
    }

    .ct-create-button-secondary {
        border-color: #dce3ed;
        background: #fff;
        color: #475569;
    }

    .ct-create-button-secondary:hover {
        background: #f8fafc;
    }

    .ct-create-button-primary {
        background: #287A57;
        color: #fff;
    }

    .ct-create-button-primary:hover {
        background: #1D6245;
    }

    @media (max-width: 700px) {
        .ct-create-heading h1 {
            font-size: 21px;
        }

        .ct-create-grid {
            grid-template-columns: 1fr;
        }

        .ct-create-field.full-width {
            grid-column: auto;
        }

        .ct-create-card {
            padding: 16px;
        }

        .ct-create-actions {
            flex-direction: column-reverse;
        }

        .ct-create-button {
            width: 100%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .ct-create-back,
        .ct-create-control,
        .ct-create-button {
            transition: none;
        }
    }
</style>

<div class="ct-create">

    <div class="ct-create-heading">
        <div>
            <h1>{{ __('shipments.create_title') }}</h1>
            <p>{{ __('shipments.create_description') }}</p>
        </div>

        <a href="{{ route('shipments.index') }}" class="ct-create-back">
            <span>&larr;</span>
            {{ __('shipments.back_to_list') }}
        </a>
    </div>

    <div class="ct-create-intro">
        <div class="ct-create-intro-icon">+</div>
        <div>
            <strong>{{ __('shipments.registration') }}</strong>
            <p>{{ __('shipments.registration_hint') }}</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="ct-create-alert">
            <strong>{{ __('shipments.form_error') }}</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('shipments.store') }}" method="POST" class="ct-create-form">
        @csrf

        <!-- Informasi Utama -->
        <section class="ct-create-card">
            <div class="ct-create-section-heading">
                <div class="ct-create-section-number">01</div>
                <div>
                    <h2>{{ __('shipments.main_information') }}</h2>
                    <p>{{ __('shipments.main_information_hint') }}</p>
                </div>
            </div>

            <div class="ct-create-grid">

                <div class="ct-create-field">
                    <label for="customer_id">
                        {{ __('shipments.customer') }} <span class="ct-create-required">*</span>
                    </label>

                    <select name="customer_id" id="customer_id" class="ct-create-control" required>
                        <option value="">{{ __('shipments.choose_customer') }}</option>

                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}"
                                {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('customer_id')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-create-field">
                    <label for="carrier_id">
                        {{ __('shipments.carrier') }} <span class="ct-create-required">*</span>
                    </label>

                    <select name="carrier_id" id="carrier_id" class="ct-create-control" required>
                        <option value="">{{ __('shipments.choose_carrier') }}</option>

                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}"
                                {{ old('carrier_id') == $carrier->id ? 'selected' : '' }}>
                                {{ $carrier->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('carrier_id')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-create-field full-width">
                    <label for="cargo_type">
                        {{ __('shipments.cargo_type') }} <span class="ct-create-required">*</span>
                    </label>

                    <input
                        type="text"
                        name="cargo_type"
                        id="cargo_type"
                        class="ct-create-control"
                        placeholder="{{ __('shipments.cargo_placeholder') }}"
                        value="{{ old('cargo_type') }}"
                        maxlength="100"
                        required
                    >

                    @error('cargo_type')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

            </div>
        </section>

        <!-- Rute Pengiriman -->
        <section class="ct-create-card">
            <div class="ct-create-section-heading">
                <div class="ct-create-section-number">02</div>
                <div>
                    <h2>{{ __('shipments.route_title') }}</h2>
                    <p>{{ __('shipments.route_hint') }}</p>
                </div>
            </div>

            <div class="ct-create-grid">

                <div class="ct-create-field">
                    <label for="origin_location_id">
                        {{ __('shipments.origin') }} <span class="ct-create-required">*</span>
                    </label>

                    <select name="origin_location_id" id="origin_location_id" class="ct-create-control" required>
                        <option value="">{{ __('shipments.choose_origin') }}</option>

                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}"
                                {{ old('origin_location_id') == $location->id ? 'selected' : '' }}>
                                {{ $location->name }} ({{ $location->city }})
                            </option>
                        @endforeach
                    </select>

                    @error('origin_location_id')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-create-field">
                    <label for="destination_location_id">
                        {{ __('shipments.destination') }} <span class="ct-create-required">*</span>
                    </label>

                    <select name="destination_location_id" id="destination_location_id" class="ct-create-control" required>
                        <option value="">{{ __('shipments.choose_destination') }}</option>

                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}"
                                {{ old('destination_location_id') == $location->id ? 'selected' : '' }}>
                                {{ $location->name }} ({{ $location->city }})
                            </option>
                        @endforeach
                    </select>

                    @error('destination_location_id')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

            </div>

            <div class="ct-create-route-note">
                <strong>{{ __('shipments.route_note_title') }}</strong>
                {{ __('shipments.route_note') }}
            </div>
        </section>

        <!-- Detail Cargo -->
        <section class="ct-create-card">
            <div class="ct-create-section-heading">
                <div class="ct-create-section-number">03</div>
                <div>
                    <h2>{{ __('shipments.cargo_details') }}</h2>
                    <p>{{ __('shipments.cargo_details_hint') }}</p>
                </div>
            </div>

            <div class="ct-create-grid">

                <div class="ct-create-field">
                    <label for="total_weight_kg">{{ __('shipments.total_weight') }}</label>

                    <input
                        type="number"
                        name="total_weight_kg"
                        id="total_weight_kg"
                        class="ct-create-control"
                        placeholder="{{ __('shipments.example_weight') }}"
                        value="{{ old('total_weight_kg') }}"
                        min="0.001"
                        step="0.001"
                    >

                    <span class="ct-create-hint">{{ __('shipments.optional_weight') }}</span>

                    @error('total_weight_kg')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-create-field">
                    <label for="total_volume_m3">{{ __('shipments.total_volume') }}</label>

                    <input
                        type="number"
                        name="total_volume_m3"
                        id="total_volume_m3"
                        class="ct-create-control"
                        placeholder="{{ __('shipments.example_volume') }}"
                        value="{{ old('total_volume_m3') }}"
                        min="0.001"
                        step="0.001"
                    >

                    <span class="ct-create-hint">{{ __('shipments.optional_volume') }}</span>

                    @error('total_volume_m3')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

            </div>
        </section>

        <!-- Jadwal Pengiriman -->
        <section class="ct-create-card">
            <div class="ct-create-section-heading">
                <div class="ct-create-section-number">04</div>
                <div>
                    <h2>{{ __('shipments.schedule') }}</h2>
                    <p>{{ __('shipments.schedule_hint') }}</p>
                </div>
            </div>

            <div class="ct-create-grid">

                <div class="ct-create-field">
                    <label for="expected_departure_at">
                        {{ __('shipments.departure_schedule') }} <span class="ct-create-required">*</span>
                    </label>

                    <input
                        type="datetime-local"
                        name="expected_departure_at"
                        id="expected_departure_at"
                        class="ct-create-control"
                        value="{{ old('expected_departure_at') }}"
                        required
                    >

                    @error('expected_departure_at')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-create-field">
                    <label for="expected_arrival_at">
                        {{ __('shipments.arrival_schedule') }} <span class="ct-create-required">*</span>
                    </label>

                    <input
                        type="datetime-local"
                        name="expected_arrival_at"
                        id="expected_arrival_at"
                        class="ct-create-control"
                        value="{{ old('expected_arrival_at') }}"
                        required
                    >

                    @error('expected_arrival_at')
                        <span class="ct-create-error">{{ $message }}</span>
                    @enderror
                </div>

            </div>
        </section>

        <!-- Rincian Pelayaran & Kontainer (Opsional) -->
        <section class="ct-create-card">
            <div class="ct-create-section-heading">
                <div class="ct-create-section-number">05</div>
                <div>
                    <h2>{{ __('maritime.shipment_fields.maritime_section') }}</h2>
                    <p>{{ __('maritime.shipment_fields.maritime_hint') }}</p>
                </div>
            </div>

            <div class="ct-create-grid">
                <div class="ct-create-field">
                    <label for="vessel_id">{{ __('maritime.shipment_fields.vessel') }}</label>
                    <select id="vessel_id" name="vessel_id" class="ct-create-control">
                        <option value="">-- {{ __('maritime.common.all') }} --</option>
                        @foreach (($vessels ?? collect()) as $vessel)
                            <option value="{{ $vessel->id }}" @selected((string) old('vessel_id') === (string) $vessel->id)>
                                {{ $vessel->name }} ({{ $vessel->imo_number }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-create-field">
                    <label for="voyage_id">{{ __('maritime.shipment_fields.voyage') }}</label>
                    <select id="voyage_id" name="voyage_id" class="ct-create-control">
                        <option value="">-- {{ __('maritime.common.all') }} --</option>
                        @foreach (($voyages ?? collect()) as $voyage)
                            <option value="{{ $voyage->id }}" @selected((string) old('voyage_id') === (string) $voyage->id)>
                                {{ $voyage->voyage_number }} ({{ $voyage->originPort?->city ?? '-' }} &rarr; {{ $voyage->destinationPort?->city ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-create-field">
                    <label for="bill_of_lading_number">{{ __('maritime.shipment_fields.bill_of_lading') }}</label>
                    <input id="bill_of_lading_number" name="bill_of_lading_number" type="text" class="ct-create-control" value="{{ old('bill_of_lading_number') }}" placeholder="BL-CT-2026-001">
                </div>

                <div class="ct-create-field">
                    <label for="booking_reference">{{ __('maritime.shipment_fields.booking_reference') }}</label>
                    <input id="booking_reference" name="booking_reference" type="text" class="ct-create-control" value="{{ old('booking_reference') }}" placeholder="BK-MAR-2026-001">
                </div>

                <div class="ct-create-field">
                    <label for="shipping_mode">{{ __('maritime.shipment_fields.shipping_mode') }}</label>
                    <select id="shipping_mode" name="shipping_mode" class="ct-create-control">
                        @foreach (['FCL', 'LCL', 'BULK', 'RORO'] as $mode)
                            <option value="{{ $mode }}" @selected(old('shipping_mode', 'FCL') === $mode)>{{ $mode }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ct-create-field">
                    <label for="incoterms">{{ __('maritime.shipment_fields.incoterms') }}</label>
                    <select id="incoterms" name="incoterms" class="ct-create-control">
                        <option value="">--</option>
                        @foreach (['FOB', 'CIF', 'CFR', 'EXW', 'DDP', 'DAP'] as $inc)
                            <option value="{{ $inc }}" @selected(old('incoterms') === $inc)>{{ $inc }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <!-- Rincian Barang (Opsional) -->
        <section class="ct-create-card">
            <div class="ct-create-section-heading" style="justify-content:space-between; flex-wrap:wrap;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="ct-create-section-number">06</div>
                    <div>
                        <h2>{{ __('shipments.items_section_title') }}</h2>
                        <p>{{ __('shipments.items_section_hint') }}</p>
                    </div>
                </div>
                <button type="button" id="addCargoItemBtn" class="ct-create-button ct-create-button-secondary" style="min-height:36px; padding:7px 12px;">
                    + {{ __('shipments.add_item') }}
                </button>
            </div>

            <div id="cargoItemsContainer" style="display:flex; flex-direction:column; gap:12px;"></div>
        </section>

        <div class="ct-create-actions">
            <a href="{{ route('shipments.index') }}" class="ct-create-button ct-create-button-secondary">
                {{ __('shipments.cancel') }}
            </a>

            <button type="submit" class="ct-create-button ct-create-button-primary">
                {{ __('shipments.save_shipment') }}
                <span>&rarr;</span>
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
        row.style.cssText = 'display:grid; grid-template-columns:2fr 2fr 1fr 1fr 1fr auto; gap:10px; align-items:end; padding:12px; border:1px solid #E1EAE4; border-radius:10px; background:#F7FAF8;';
        row.innerHTML = `
            <div class="ct-create-field">
                <label>{{ __('shipments.item_name') }}</label>
                <input type="text" name="items[${idx}][item_name]" class="ct-create-control" placeholder="{{ __('shipments.item_name_placeholder') }}" maxlength="150" required>
            </div>
            <div class="ct-create-field">
                <label>{{ __('shipments.item_description') }}</label>
                <input type="text" name="items[${idx}][description]" class="ct-create-control" placeholder="{{ __('shipments.item_description_placeholder') }}" maxlength="500">
            </div>
            <div class="ct-create-field">
                <label>{{ __('shipments.quantity') }}</label>
                <input type="number" name="items[${idx}][quantity]" class="ct-create-control" value="1" min="1">
            </div>
            <div class="ct-create-field">
                <label>{{ __('shipments.weight_per_unit') }}</label>
                <input type="number" name="items[${idx}][unit_weight_kg]" class="ct-create-control" min="0.001" step="0.001">
            </div>
            <div class="ct-create-field">
                <label>{{ __('shipments.volume_per_unit') }}</label>
                <input type="number" name="items[${idx}][unit_volume_m3]" class="ct-create-control" min="0.001" step="0.001">
            </div>
            <button type="button" class="ct-create-button ct-create-button-secondary" style="min-height:43px; padding:8px 12px;" onclick="this.parentElement.remove()">{{ __('shipments.remove_item') }}</button>
        `;
        container.appendChild(row);
        idx++;
    });
})();
</script>
@endsection