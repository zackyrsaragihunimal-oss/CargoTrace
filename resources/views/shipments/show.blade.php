
@extends('layouts.app')

@section('title', __('shipments.detail_title'))
@section('header', __('shipments.detail_title'))

@section('sidebar-menu')
    <a href="{{ route('shipments.index') }}"
       class="{{ request()->routeIs('shipments.*') ? 'active' : '' }}">
        {{ __('shipments.menu') }}
    </a>
@endsection

@section('content')

    @if(auth()->user()->isAdmin() && auth()->user()->is_active)
        <div class="ct-panel">
            <div class="ct-panel-heading">
                <h3>{{ __('admin.assign_operator') }}</h3>
            </div>
            <form id="assign-operator-form" method="POST" action="{{ url('/api/shipments/' . $shipment->id . '/assign-operator') }}" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                @csrf
                <label for="operator_id" style="font-size:12px; font-weight:700; color:#334155;">{{ __('admin.select_operator') }}</label>
                <select name="operator_id" id="operator_id" style="min-height:40px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:12px;">
                    <option value="">-- {{ __('admin.no_operator') }} --</option>
                    @foreach(($operators ?? collect()) as $op)
                        <option value="{{ $op->id }}" {{ (int) $shipment->operator_id === (int) $op->id ? 'selected' : '' }}>
                            {{ $op->name }} (ID: {{ $op->id }})
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="ct-back" style="background:#287A57; color:#fff; border-color:#287A57; cursor:pointer;">{{ __('admin.assign_button') }}</button>
            </form>
            <div id="assign-operator-result" style="margin-top:10px; font-size:12px; font-weight:600;" aria-live="polite"></div>
        </div>
        <script>
            document.getElementById('assign-operator-form').addEventListener('submit', async function(e) {
                e.preventDefault();
                const form = e.target;
                const resultDiv = document.getElementById('assign-operator-result');
                const operatorSelect = form.querySelector('#operator_id');
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            operator_id: operatorSelect.value ? Number(operatorSelect.value) : null
                        }),
                        credentials: 'same-origin'
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (response.ok) {
                        const msg = document.createElement('span');
                        msg.style.color = '#1D6245';
                        msg.textContent = payload.message || '{{ __('admin.assign_success') }}';
                        resultDiv.replaceChildren(msg);
                        const opDisplay = document.getElementById('assigned-operator-display');
                        if (opDisplay && payload.data) {
                            opDisplay.textContent = payload.data.operator?.name || '{{ __('admin.no_operator') }}';
                        }
                    } else {
                        const msg = document.createElement('span');
                        msg.style.color = '#b91c1c';
                        msg.textContent = payload.message || '{{ __('admin.assign_error') }}';
                        resultDiv.replaceChildren(msg);
                    }
                } catch {
                    const msg = document.createElement('span');
                    msg.style.color = '#b91c1c';
                    msg.textContent = '{{ __('admin.assign_error') }}';
                    resultDiv.replaceChildren(msg);
                }
            });
        </script>
    @endif

<style>
    .ct-detail {
        width: 100%;
        max-width: 1450px;
        margin: 0 auto;
        color: #172033;
    }

    .ct-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 20px;
    }

    .ct-heading h1 {
        margin: 0 0 6px;
        color: #172b4d;
        font-size: 24px;
        font-weight: 750;
        letter-spacing: -.5px;
    }

    .ct-heading p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.6;
    }

    .ct-back {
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
        transition: background .2s ease, border-color .2s ease;
    }

    .ct-back:hover {
        border-color: #287A57;
        background: #E8F3EC;
    }

    .ct-hero {
        position: relative;
        display: grid;
        grid-template-columns: minmax(0, 1.5fr) minmax(180px, .65fr);
        align-items: center;
        gap: 20px;
        overflow: hidden;
        padding: 25px 28px;
        margin-bottom: 18px;
        border: 1px solid #C9E3D3;
        border-radius: 14px;
        background: linear-gradient(115deg, #E8F3EC, #fff 75%);
    }

    .ct-eyebrow {
        display: inline-block;
        margin-bottom: 12px;
        padding: 6px 10px;
        border: 1px solid #C9E3D3;
        border-radius: 20px;
        background: #fff;
        color: #287A57;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .7px;
    }

    .ct-hero h2 {
        margin: 0 0 10px;
        color: #142B45;
        font-size: clamp(22px, 3vw, 29px);
        font-weight: 800;
        overflow-wrap: anywhere;
    }

    .ct-hero p {
        max-width: 560px;
        margin: 0;
        color: #64766C;
        font-size: 12px;
        line-height: 1.7;
    }

    .ct-hero-status {
        display: inline-block;
        margin-top: 15px;
        padding: 7px 12px;
        border: 1px solid #C9E3D3;
        border-radius: 20px;
        background: #E8F3EC;
        color: #1D6245;
        font-size: 10px;
        font-weight: 800;
    }

    .ct-hero-mascot {
        position: relative;
        z-index: 1;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .ct-hero-mascot img {
        display: block;
        width: 100%;
        max-width: 190px;
        max-height: 190px;
        object-fit: contain;
    }

    .ct-panel {
        padding: 20px;
        margin-bottom: 16px;
        border: 1px solid #e5eaf1;
        border-radius: 12px;
        background: #fff;
    }

    .ct-panel-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }

    .ct-panel-heading h3 {
        margin: 0;
        color: #172b4d;
        font-size: 15px;
        font-weight: 750;
    }

    .ct-panel-heading span {
        color: #94a3b8;
        font-size: 10px;
        font-weight: 600;
    }

    .ct-route {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
        align-items: center;
        gap: 18px;
        padding: 20px;
        border: 1px solid #edf0f5;
        border-radius: 10px;
        background: #f8fafc;
    }

    .ct-route-label {
        margin-bottom: 7px;
        color: #94a3b8;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .7px;
    }

    .ct-route-city {
        color: #172b4d;
        font-size: 18px;
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .ct-route-country {
        margin-top: 5px;
        color: #64748b;
        font-size: 11px;
    }

    .ct-route-icon {
        display: grid;
        width: 42px;
        height: 42px;
        place-items: center;
        border: 1px solid #C9E3D3;
        border-radius: 50%;
        background: #E8F3EC;
        color: #287A57;
        font-size: 20px;
    }

    .ct-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .ct-info {
        min-width: 0;
        padding: 15px;
        border: 1px solid #edf0f5;
        border-radius: 9px;
        background: #fafbfc;
    }

    .ct-info small {
        display: block;
        margin-bottom: 7px;
        color: #94a3b8;
        font-size: 10px;
    }

    .ct-info strong {
        display: block;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .ct-schedule {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .ct-schedule-item {
        padding: 15px;
        border: 1px solid #edf0f5;
        border-radius: 9px;
        background: #fafbfc;
    }

    .ct-schedule-item small {
        display: block;
        margin-bottom: 8px;
        color: #94a3b8;
        font-size: 10px;
    }

    .ct-schedule-item strong {
        color: #1e40af;
        font-size: 12px;
        font-weight: 750;
        overflow-wrap: anywhere;
    }

    .ct-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #edf0f5;
        border-radius: 9px;
    }

    .ct-table {
        width: 100%;
        min-width: 570px;
        border-collapse: collapse;
    }

    .ct-table th {
        padding: 12px 13px;
        border-bottom: 1px solid #e5eaf1;
        background: #f6f8fb;
        color: #64748b;
        font-size: 10px;
        font-weight: 750;
        letter-spacing: .4px;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .ct-table td {
        padding: 13px;
        border-bottom: 1px solid #edf0f5;
        color: #475569;
        font-size: 11px;
        vertical-align: middle;
    }

    .ct-table tbody tr {
        transition: background .15s ease;
    }

    .ct-table tbody tr:hover {
        background: #fafcff;
    }

    .ct-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .ct-table td strong {
        color: #334155;
        font-weight: 700;
    }

    .ct-muted {
        margin-top: 4px;
        color: #94a3b8;
        font-size: 10px;
        line-height: 1.5;
    }

    .ct-empty {
        padding: 28px 12px !important;
        color: #94a3b8 !important;
        text-align: center;
    }

    .ct-timeline {
        margin-left: 8px;
        padding-left: 23px;
        border-left: 2px solid #C9E3D3;
    }

    .ct-timeline-item {
        position: relative;
        padding-bottom: 23px;
    }

    .ct-timeline-item:last-child {
        padding-bottom: 0;
    }

    .ct-timeline-item::before {
        position: absolute;
        top: 2px;
        left: -30px;
        width: 10px;
        height: 10px;
        border: 3px solid #E8F3EC;
        border-radius: 50%;
        background: #287A57;
        content: "";
    }

    .ct-timeline-item strong {
        display: block;
        margin-bottom: 7px;
        color: #1e3a5f;
        font-size: 12px;
        font-weight: 750;
    }

    .ct-timeline-item p {
        margin: 5px 0;
        color: #64748b;
        font-size: 11px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .ct-timeline-item small {
        display: inline-block;
        margin-top: 5px;
        color: #94a3b8;
        font-size: 10px;
    }

    .ct-exception {
        display: inline-block;
        padding: 5px 9px;
        border: 1px solid #fed7aa;
        border-radius: 20px;
        background: #fff7ed;
        color: #c2410c;
        font-size: 10px;
        font-weight: 750;
    }

    .ct-footer-note {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 17px;
        border: 1px solid #C9E3D3;
        border-radius: 10px;
        background: #E8F3EC;
        color: #334B40;
        font-size: 11px;
        line-height: 1.6;
    }

    .ct-footer-note strong {
        flex-shrink: 0;
        color: #1D6245;
        font-weight: 750;
    }

    @media (max-width: 900px) {
        .ct-grid,
        .ct-schedule {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .ct-heading h1 {
            font-size: 21px;
        }

        .ct-hero {
            grid-template-columns: 1fr;
            padding: 20px;
        }

        .ct-hero-mascot img {
            max-width: 145px;
            max-height: 145px;
        }

        .ct-route {
            gap: 9px;
            padding: 14px;
        }

        .ct-route-city {
            font-size: 14px;
        }

        .ct-route-icon {
            width: 34px;
            height: 34px;
            font-size: 16px;
        }

        .ct-grid,
        .ct-schedule {
            grid-template-columns: 1fr;
        }

        .ct-panel {
            padding: 14px;
        }

        .ct-footer-note {
            align-items: flex-start;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .ct-back,
        .ct-table tbody tr {
            transition: none;
        }
    }
</style>

<div class="ct-detail">

    <div class="ct-heading">
        <div>
            <h1>{{ __('shipments.detail_title') }}</h1>
            <p>{{ __('shipments.detail_description') }}</p>
        </div>

        <a href="{{ route('shipments.index') }}" class="ct-back">
            {{ __('shipments.back') }}
        </a>
    </div>

    {{-- HERO SHIPMENT --}}
    <section class="ct-hero">
        <div>
            <span class="ct-eyebrow">{{ __('shipments.hero_eyebrow') }}</span>

            <h2>{{ $shipment->shipment_number }}</h2>

            <p>
                {{ __('shipments.hero_description') }}

            </p>

            <span class="ct-hero-status">
                {{ __('shipments.statuses.' . $shipment->current_status) }}
            </span>
        </div>

        <div class="ct-hero-mascot">
            <img
                src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/02_Shipment_Delivery/jek-package.png') }}"
                alt="JEK membawa paket CargoTrace"
            >
        </div>
    </section>

    {{-- ROUTE --}}
    <section class="ct-panel">
        <div class="ct-panel-heading">
            <h3>{{ __('shipments.route_subtitle') }}</h3>
            <span>{{ __('shipments.origin_label') }} / {{ __('shipments.destination_label') }}</span>
        </div>

        <div class="ct-route">
            <div>
                <div class="ct-route-label">{{ __('shipments.origin_label') }}</div>
                <div class="ct-route-city">
                    {{ $shipment->originLocation->city ?? '-' }}
                </div>
                <div class="ct-route-country">
                    {{ $shipment->originLocation->country ?? '-' }}
                </div>
            </div>

            <div class="ct-route-icon">&rarr;</div>

            <div>
                <div class="ct-route-label">{{ __('shipments.destination_label') }}</div>
                <div class="ct-route-city">
                    {{ $shipment->destinationLocation->city ?? '-' }}
                </div>
                <div class="ct-route-country">
                    {{ $shipment->destinationLocation->country ?? '-' }}
                </div>
            </div>
        </div>
    </section>

    {{-- NATIONAL ROUTE MAP --}}
    <x-indonesia-shipment-map
        :shipments="[$mapData]"
        :single="true"
        height="360px"
    />


    {{-- EXTERNAL WEATHER CONTEXT --}}
    <section class="ct-panel">
        <div class="ct-panel-heading">
            <h3>{{ __('shipments.weather.title') }}</h3>
            <span>{{ __('shipments.weather.subtitle') }}</span>
        </div>

        @if (!empty($weather) && !empty($weather['available']))
            <div class="ct-grid">
                <div class="ct-info">
                    <small>{{ __('shipments.location') }}</small>
                    <strong>{{ $weather['location'] ?? ($shipment->destinationLocation->city ?? '-') }}</strong>
                </div>
                <div class="ct-info">
                    <small>{{ __('shipments.weather.temperature') }}</small>
                    <strong>{{ $weather['temperature_c'] }} &deg;C ({{ __('shipments.weather.conditions.' . ($weather['condition_key'] ?? 'unknown')) }})</strong>
                </div>
                <div class="ct-info">
                    <small>{{ __('shipments.weather.wind') }}</small>
                    <strong>{{ $weather['wind_speed_kmh'] ?? '-' }} km/h</strong>
                </div>
            </div>
        @else
            <div class="ct-footer-note">
                <strong>{{ $weather['source'] ?? 'Weather' }}:</strong>
                <span>{{ __('shipments.weather.unavailable') }}</span>
            </div>
        @endif
    </section>

    {{-- SHIPMENT INFORMATION --}}
    <section class="ct-panel">
        <div class="ct-panel-heading">
            <h3>{{ __('shipments.information_title') }}</h3>
            <span>{{ __('shipments.information_title') }}</span>
        </div>

        <div class="ct-grid">
            <div class="ct-info">
                <small>{{ __('shipments.customer') }}</small>
                <strong>{{ $shipment->customer->name ?? '-' }}</strong>
            </div>

            <div class="ct-info">
                <small>{{ __('shipments.carrier') }}</small>
                <strong>{{ $shipment->carrier->name ?? '-' }}</strong>
            </div>

            <div class="ct-info">
                <small>{{ __('shipments.cargo_type') }}</small>
                <strong>{{ $shipment->cargo_type ?? '-' }}</strong>
            </div>

            <div class="ct-info">
                <small>{{ __('shipments.total_weight') }}</small>
                <strong>{{ $shipment->total_weight_kg ?? '0' }} kg</strong>
            </div>

            <div class="ct-info">
                <small>{{ __('shipments.total_volume') }}</small>
                <strong>{{ $shipment->total_volume_m3 ?? '0' }} {{ __('shipments.units.cubic_metre') }}</strong>
            </div>

            <div class="ct-info">
                <small>{{ __('shipments.created_by') }}</small>
                <strong>{{ $shipment->creator->name ?? '-' }}</strong>
            </div>

            <div class="ct-info">
                <small>{{ __('admin.assigned_operator') }}</small>
                <strong id="assigned-operator-display">{{ $shipment->operator?->name ?? __('admin.no_operator') }}</strong>
            </div>
        </div>
    </section>

    {{-- SCHEDULE --}}
    <section class="ct-panel">
        <div class="ct-panel-heading">
            <h3>{{ __('shipments.schedule_title') }}</h3>
            <span>{{ __('shipments.schedule_title') }}</span>
        </div>

        <div class="ct-schedule">
            <div class="ct-schedule-item">
                <small>{{ __('shipments.departure_schedule') }}</small>
                <strong>
                    {{ $shipment->expected_departure_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                </strong>
            </div>

            <div class="ct-schedule-item">
                <small>{{ __('shipments.arrival_schedule') }}</small>
                <strong>
                    {{ $shipment->expected_arrival_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                </strong>
            </div>

            <div class="ct-schedule-item">
                <small>{{ __('shipments.latest_estimated_arrival') }}</small>
                <strong>
                    {{ $shipment->estimated_arrival_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                </strong>
            </div>

            <div class="ct-schedule-item">
                <small>{{ __('shipments.actual_departure') }}</small>
                <strong>
                    {{ $shipment->actual_departure_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                </strong>
            </div>

            <div class="ct-schedule-item">
                <small>{{ __('shipments.actual_arrival') }}</small>
                <strong>
                    {{ $shipment->actual_arrival_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                </strong>
            </div>

            <div class="ct-schedule-item">
                <small>{{ __('shipments.last_updated') }}</small>
                <strong>
                    {{ $shipment->updated_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                </strong>
            </div>
        </div>
    </section>

    {{-- CARGO ITEMS --}}
    <section class="ct-panel">
        <div class="ct-panel-heading">
            <h3>{{ __('shipments.items_title') }}</h3>
            <span>{{ __('shipments.items_subtitle') }}</span>
        </div>

        <div class="ct-table-wrap">
            <table class="ct-table">
                <thead>
                    <tr>
                        <th>{{ __('shipments.item_name') }}</th>
                        <th>{{ __('shipments.item_description') }}</th>
                        <th>{{ __('shipments.quantity') }}</th>
                        <th>{{ __('shipments.weight_per_unit') }}</th>
                        <th>{{ __('shipments.volume_per_unit') }}</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($shipment->items as $item)
                        <tr>
                            <td><strong>{{ $item->item_name }}</strong></td>
                            <td>{{ $item->description ?? '-' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->unit_weight_kg ?? '0' }} kg</td>
                            <td>{{ $item->unit_volume_m3 ?? '0' }} {{ __('shipments.units.cubic_metre') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="ct-empty">
                                {{ __('shipments.no_items') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- TRACKING --}}
    <section class="ct-panel">
        <div class="ct-panel-heading">
            <h3>{{ __('shipments.tracking_title') }}</h3>
            <span>{{ __('shipments.tracking_subtitle') }}</span>
        </div>

        @if (session('success'))
            <div style="margin: 14px 0; padding: 12px 15px; border: 1px solid #a7f3d0; border-radius: 9px; background: #ecfdf5; color: #065f46;">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="margin: 14px 0; padding: 12px 15px; border: 1px solid #fecaca; border-radius: 9px; background: #fef2f2; color: #991b1b;">
                <strong>{{ __('shipments.tracking_error') }}</strong>
                <ul style="margin: 7px 0 0 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (in_array(auth()->user()->role, ['admin', 'operator'], true))
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}"
                  style="display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; margin:18px 0 22px; padding:16px; border:1px solid #C9E3D3; border-radius:12px; background:#F7FAF8;">
                @csrf
                <div>
                    <label for="event_type" style="display:block; margin-bottom:6px; font-size:12px; font-weight:700;">{{ __('shipments.event_type') }}</label>
                    <select id="event_type" name="event_type" required style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:7px;">
                        <option value="BOOKING">{{ __('shipments.events.BOOKING') }}</option>
                        <option value="PICKUP">{{ __('shipments.events.PICKUP') }}</option>
                        <option value="DEPARTURE">{{ __('shipments.events.DEPARTURE') }}</option>
                        <option value="ARRIVAL">{{ __('shipments.events.ARRIVAL') }}</option>
                        <option value="DELIVERY">{{ __('shipments.events.DELIVERY') }}</option>
                        <option value="INSPECTION">{{ __('shipments.events.INSPECTION') }}</option>
                    </select>
                </div>
                <div>
                    <label for="event_at" style="display:block; margin-bottom:6px; font-size:12px; font-weight:700;">{{ __('shipments.event_time') }}</label>
                    <input id="event_at" type="datetime-local" name="event_at" value="{{ old('event_at', now()->format('Y-m-d\TH:i')) }}" required style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:7px;">
                </div>
                <div>
                    <label for="location_name" style="display:block; margin-bottom:6px; font-size:12px; font-weight:700;">{{ __('shipments.location') }}</label>
                    <input id="location_name" type="text" name="location_name" value="{{ old('location_name') }}" maxlength="150" placeholder="{{ __('shipments.location_placeholder') }}" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:7px;">
                </div>
                <div style="grid-column:1/-1;">
                    <label for="tracking_description" style="display:block; margin-bottom:6px; font-size:12px; font-weight:700;">{{ __('shipments.event_description') }}</label>
                    <textarea id="tracking_description" name="description" rows="2" maxlength="2000" placeholder="{{ __('shipments.description_placeholder') }}" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:7px; resize:vertical;">{{ old('description') }}</textarea>
                </div>
                <div style="grid-column:1/-1;">
                    <button type="submit" style="padding:10px 17px; border:0; border-radius:8px; background:#287A57; color:white; font-weight:700; cursor:pointer;">{{ __('shipments.save_tracking') }}</button>
                </div>
            </form>
        @endif

        @if ($shipment->trackingEvents->isNotEmpty())
            <div class="ct-timeline">
                @foreach ($shipment->trackingEvents->sortBy('event_at') as $event)
                    <div class="ct-timeline-item">
                        <strong>
                            {{ \Illuminate\Support\Facades\Lang::has('shipments.events.' . ($event->event_type ?? '')) ? __('shipments.events.' . $event->event_type) : __('shipments.default_activity') }}
                        </strong>

                        <p>
                            {{ __('shipments.tracking_status') }}:
                            {{ \Illuminate\Support\Facades\Lang::has('shipments.statuses.' . ($event->status ?? '')) ? __('shipments.statuses.' . $event->status) : str_replace('_', ' ', $event->status ?? '-') }}
                        </p>

                        <p>
                            {{ __('shipments.location') }}: {{ $event->location_name ?? '-' }}
                        </p>

                        @if ($event->description)
                            <p>{{ $event->description }}</p>
                        @endif

                        <small>
                            {{ $event->event_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                        </small>
                    </div>
                @endforeach
            </div>
        @else
            <div class="ct-footer-note">
                <strong>JEK:</strong>
                {{ __('shipments.no_tracking') }}
            </div>
        @endif
    </section>

    {{-- EXCEPTIONS --}}
    <section class="ct-panel">
        <div class="ct-panel-heading">
            <div>
                <h3>{{ __('shipments.exceptions_title') }}</h3>
                <span>{{ __('shipments.exceptions_subtitle') }}</span>
            </div>
            @if (in_array(auth()->user()->role, ['admin', 'operator'], true))
                <a href="{{ route('exceptions.index', ['shipment_id' => $shipment->id]) }}" class="ct-back" style="min-height:34px; padding:6px 12px;">
                    + {{ __('shipments.report_exception') }}
                </a>
            @endif
        </div>

        <div class="ct-table-wrap">
            <table class="ct-table">
                <thead>
                    <tr>
                        <th>{{ __('shipments.exception_code') }}</th>
                        <th>{{ __('shipments.exception_title') }}</th>
                        <th>{{ __('shipments.severity') }}</th>
                        <th>{{ __('exceptions.columns.status') }}</th>
                        <th>{{ __('shipments.date') }}</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($shipment->exceptions->sortByDesc('detected_at') as $exception)
                        <tr>
                            <td>{{ \Illuminate\Support\Facades\Lang::has('exceptions.codes.' . $exception->exception_code) ? __('exceptions.codes.' . $exception->exception_code) : str_replace('_', ' ', $exception->exception_code) }}</td>
                            <td>
                                <strong>{{ $exception->title }}</strong>
                                <div class="ct-muted">
                                    {{ $exception->description ?? '-' }}
                                </div>
                            </td>
                            <td>{{ \Illuminate\Support\Facades\Lang::has('exceptions.severities.' . $exception->severity) ? __('exceptions.severities.' . $exception->severity) : $exception->severity }}</td>
                            <td>
                                <span class="ct-exception">
                                    {{ \Illuminate\Support\Facades\Lang::has('exceptions.statuses.' . $exception->status) ? __('exceptions.statuses.' . $exception->status) : $exception->status }}
                                </span>
                            </td>
                            <td>
                                {{ $exception->detected_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="ct-empty">
                                {{ __('shipments.no_exceptions') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="ct-footer-note">
        <strong>CargoTrace</strong>
        <span>{{ __('shipments.footer_tagline') }}</span>
    </div>

</div>

@endsection
