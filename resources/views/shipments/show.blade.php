@extends('layouts.app')

@section('title', __('shipments.detail_title'))
@section('header', __('shipments.detail_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('shipments.hero_eyebrow')"
        :title="__('shipments.detail_title')"
        :subtitle="__('shipments.detail_description')"
    >
        <x-slot:actions>
            @if (auth()->user()->isAdmin() && auth()->user()->is_active)
                <a href="{{ route('shipments.edit', $shipment) }}" class="ct-btn ct-btn-navy ct-btn-sm">
                    {{ __('maritime.common.edit') }}
                </a>
                @if (! in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true))
                    <form
                        method="POST"
                        action="{{ route('shipments.cancel', $shipment) }}"
                        data-confirm-message="{{ __('maritime.common.confirm_delete') }}"
                    >
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="ct-btn ct-btn-danger ct-btn-sm">
                            {{ __('maritime.shipment_fields.cancel_button') }}
                        </button>
                    </form>
                @endif
            @endif
            <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">&larr; {{ __('shipments.back') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-hero-banner">
        <div class="ct-hero-copy">
            <span class="ct-hero-eyebrow">{{ __('shipments.hero_eyebrow') }}</span>
            <h1>{{ $shipment->shipment_number }}</h1>
            <p>{{ __('shipments.hero_description') }}</p>
            <div class="ct-m-actions" style="margin-top:14px;">
                <x-ui.status-badge
                    :status="$shipment->current_status"
                    :label="__('shipments.statuses.' . $shipment->current_status)"
                />
                @if ($shipment->delay_minutes > 0)
                    <span class="ct-pill ct-pill-amber">{{ __('maritime.ui.delay_detected_badge', ['minutes' => $shipment->delay_minutes]) }}</span>
                @endif
            </div>
        </div>
        <img
            src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/02_Shipment_Delivery/jek-package.png') }}"
            alt="JEK CargoTrace"
            class="ct-hero-mascot"
        >
    </section>

    <div class="ct-shipment-grid">
        <div class="ct-side-stack">
            <section class="ct-m-card" style="margin-bottom:0;">
                <div class="ct-m-card-header">
                    <div>
                        <h3>{{ __('shipments.route_subtitle') }}</h3>
                        <p>{{ __('shipments.origin_label') }} / {{ __('shipments.destination_label') }}</p>
                    </div>
                </div>
                <div class="ct-corridor">
                    <div class="ct-corridor-node">
                        <small style="display:block; font-size:11px; font-weight:800; color:var(--ct-text-muted); text-transform:uppercase;">{{ __('shipments.origin_label') }}</small>
                        <strong style="display:block; margin-top:4px; font-size:17px; color:var(--ct-navy);">{{ $shipment->originLocation->city ?? '-' }}</strong>
                        <span style="font-size:12px; color:var(--ct-text-muted);">{{ $shipment->originLocation->name ?? '' }} &middot; {{ $shipment->originLocation->country ?? '-' }}</span>
                    </div>
                    <div class="ct-corridor-arrow" aria-hidden="true">
                        <x-ui.icon name="arrow-right" />
                    </div>
                    <div class="ct-corridor-node" style="text-align:right;">
                        <small style="display:block; font-size:11px; font-weight:800; color:var(--ct-text-muted); text-transform:uppercase;">{{ __('shipments.destination_label') }}</small>
                        <strong style="display:block; margin-top:4px; font-size:17px; color:var(--ct-navy);">{{ $shipment->destinationLocation->city ?? '-' }}</strong>
                        <span style="font-size:12px; color:var(--ct-text-muted);">{{ $shipment->destinationLocation->name ?? '' }} &middot; {{ $shipment->destinationLocation->country ?? '-' }}</span>
                    </div>
                </div>
                <x-maritime.sailing-animation context="corridor" />
            </section>

            <x-indonesia-shipment-map
                :shipments="[$mapData]"
                :single="true"
                height="340px"
            />

            <section class="ct-m-card" style="margin-bottom:0;">
                <div class="ct-m-card-header">
                    <div>
                        <h3>{{ __('shipments.weather.title') }}</h3>
                        <p>{{ __('shipments.weather.subtitle') }}</p>
                    </div>
                    <span class="ct-pill ct-pill-sky">Open-Meteo</span>
                </div>
                <div class="ct-weather-strip">
                    @foreach (['origin' => $maritimeWeather['origin'] ?? null, 'destination' => $maritimeWeather['destination'] ?? null] as $weatherType => $weatherData)
                        <div>
                            <x-maritime.weather-card
                                :weather="$weatherData"
                                :title="$weatherType === 'origin' ? __('maritime.shipment_fields.origin_weather') : __('maritime.shipment_fields.destination_weather')"
                            />
                            @if (!empty($weatherData['available']))
                                <div style="margin-top:6px; font-size:11px; color:var(--ct-text-light);">
                                    {{ __('shipments.weather.source') }}: {{ $weatherData['source'] ?? 'Open-Meteo' }}
                                    &middot; {{ __('shipments.weather.observed_at') }}: {{ $weatherData['observed_at'] ?? '-' }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <x-maritime.ais-card :vessel="$shipment->vessel" :ais-status="$aisStatus" />

            <section class="ct-m-card" style="margin-bottom:0;">
                <div class="ct-m-card-header">
                    <div>
                        <h3>{{ __('shipments.items_title') }}</h3>
                        <p>{{ __('shipments.items_subtitle') }}</p>
                    </div>
                </div>

                @if ($shipment->items->isEmpty())
                    <x-ui.empty-state :title="__('shipments.no_items')" />
                @else
                    <div class="ct-m-table-wrap">
                        <table class="ct-m-table" style="min-width:520px;">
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
                                @foreach ($shipment->items as $item)
                                    <tr>
                                        <td><strong>{{ $item->item_name }}</strong></td>
                                        <td>{{ $item->description ?? '-' }}</td>
                                        <td class="ct-tabular">{{ $item->quantity }}</td>
                                        <td class="ct-tabular">{{ $item->unit_weight_kg ?? '0' }} kg</td>
                                        <td class="ct-tabular">{{ $item->unit_volume_m3 ?? '0' }} {{ __('shipments.units.cubic_metre') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <div class="ct-m-grid-2">
                <section class="ct-m-card" style="margin-bottom:0;">
                    <div class="ct-m-card-header">
                        <h3>{{ __('maritime.menu.containers') }}</h3>
                        @if (in_array(auth()->user()->role, ['admin', 'operator'], true))
                            <a href="{{ route('containers.create', ['shipment_id' => $shipment->id]) }}" class="ct-btn ct-btn-sm ct-btn-outline">+ {{ __('maritime.common.create') }}</a>
                        @endif
                    </div>

                    @if ($shipment->containers->isEmpty())
                        <x-ui.empty-state :title="__('maritime.common.empty')" />
                    @else
                        <div class="ct-m-table-wrap">
                            <table class="ct-m-table" style="min-width:300px;">
                                <thead>
                                    <tr>
                                        <th>{{ __('maritime.containers.container_number') }}</th>
                                        <th>{{ __('maritime.containers.size_type') }}</th>
                                        <th>{{ __('maritime.common.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($shipment->containers as $c)
                                        <tr>
                                            <td><a href="{{ route('containers.show', $c) }}">{{ $c->container_number }}</a></td>
                                            <td>{{ $c->size_type }}</td>
                                            <td><x-ui.status-badge :status="$c->status" :label="__('maritime.containers.statuses.' . $c->status)" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <section class="ct-m-card" style="margin-bottom:0;">
                    <div class="ct-m-card-header">
                        <h3>{{ __('maritime.menu.manifests') }}</h3>
                        @if (in_array(auth()->user()->role, ['admin', 'operator'], true))
                            <a href="{{ route('manifests.create', ['shipment_id' => $shipment->id]) }}" class="ct-btn ct-btn-sm ct-btn-outline">+ {{ __('maritime.common.create') }}</a>
                        @endif
                    </div>

                    @if ($shipment->manifests->isEmpty())
                        <x-ui.empty-state :title="__('maritime.common.empty')" />
                    @else
                        <div class="ct-m-table-wrap">
                            <table class="ct-m-table" style="min-width:300px;">
                                <thead>
                                    <tr>
                                        <th>{{ __('maritime.manifests.manifest_number') }}</th>
                                        <th>{{ __('maritime.manifests.bill_of_lading_number') }}</th>
                                        <th>{{ __('maritime.manifests.customs_status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($shipment->manifests as $m)
                                        <tr>
                                            <td><a href="{{ route('manifests.show', $m) }}">{{ $m->manifest_number }}</a></td>
                                            <td>{{ $m->bill_of_lading_number ?? '-' }}</td>
                                            <td><x-ui.status-badge :status="$m->customs_status" :label="__('maritime.manifests.statuses.' . $m->customs_status)" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>

            <section class="ct-m-card" style="margin-bottom:0;">
                <div class="ct-m-card-header">
                    <div>
                        <h3>{{ __('shipments.exceptions_title') }}</h3>
                        <p>{{ __('shipments.exceptions_subtitle') }}</p>
                    </div>
                    @if (in_array(auth()->user()->role, ['admin', 'operator'], true))
                        <a href="{{ route('exceptions.index', ['shipment_id' => $shipment->id]) }}" class="ct-btn ct-btn-sm ct-btn-outline">
                            + {{ __('shipments.report_exception') }}
                        </a>
                    @endif
                </div>

                @if ($shipment->exceptions->isEmpty())
                    <x-ui.empty-state :title="__('shipments.no_exceptions')" />
                @else
                    <div class="ct-m-table-wrap">
                        <table class="ct-m-table" style="min-width:520px;">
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
                                @foreach ($shipment->exceptions->sortByDesc('detected_at') as $exception)
                                    <tr>
                                        <td>
                                            {{ \Illuminate\Support\Facades\Lang::has('exceptions.codes.' . $exception->exception_code) ? __('exceptions.codes.' . $exception->exception_code) : str_replace('_', ' ', $exception->exception_code) }}
                                        </td>
                                        <td>
                                            <strong>{{ $exception->title }}</strong>
                                            <span class="ct-subcell">{{ $exception->description ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <x-ui.status-badge
                                                :status="$exception->severity"
                                                :label="\Illuminate\Support\Facades\Lang::has('exceptions.severities.' . $exception->severity) ? __('exceptions.severities.' . $exception->severity) : $exception->severity"
                                            />
                                        </td>
                                        <td>
                                            <x-ui.status-badge
                                                :status="$exception->status"
                                                :label="\Illuminate\Support\Facades\Lang::has('exceptions.statuses.' . $exception->status) ? __('exceptions.statuses.' . $exception->status) : $exception->status"
                                            />
                                        </td>
                                        <td class="ct-tabular">{{ $exception->detected_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="ct-side-stack">
            @if(auth()->user()->isAdmin() && auth()->user()->is_active)
                <section class="ct-m-card" style="margin-bottom:0;" aria-label="{{ __('admin.assign_operator') }}">
                    <div class="ct-m-card-header">
                        <h3>{{ __('admin.assign_operator') }}</h3>
                    </div>
                    <form id="assign-operator-form" method="POST" action="{{ url('/api/shipments/' . $shipment->id . '/assign-operator') }}" style="display:flex; flex-direction:column; gap:10px;">
                        @csrf
                        <div class="ct-field">
                            <label for="operator_id">{{ __('admin.select_operator') }}</label>
                            <select name="operator_id" id="operator_id" class="ct-select">
                                <option value="">-- {{ __('admin.no_operator') }} --</option>
                                @foreach(($operators ?? collect()) as $op)
                                    <option value="{{ $op->id }}" @selected((int) $shipment->operator_id === (int) $op->id)>
                                        {{ $op->name }} (ID: {{ $op->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="ct-btn ct-btn-primary ct-btn-sm">{{ __('admin.assign_button') }}</button>
                    </form>
                    <div id="assign-operator-result" style="margin-top:10px; font-size:12px; font-weight:600;" aria-live="polite"></div>
                </section>
            @endif

            <section class="ct-m-card" style="margin-bottom:0;">
                <div class="ct-m-card-header">
                    <h3>{{ __('shipments.information_title') }}</h3>
                </div>
                @if ($shipment->destinationLocation)
                    <div style="margin-bottom:12px;">
                        <x-maritime.port-photo :port="$shipment->destinationLocation" variant="showcase" />
                    </div>
                @endif
                <div class="ct-m-grid-2" style="gap:10px;">
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.customer') }}</small>
                        <strong>{{ $shipment->customer->name ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.carrier') }}</small>
                        <strong>{{ $shipment->carrier->name ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('admin.assigned_operator') }}</small>
                        <strong id="assigned-operator-display">{{ $shipment->operator?->name ?? __('admin.no_operator') }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.cargo_type') }}</small>
                        <strong>{{ $shipment->cargo_type ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.total_weight') }}</small>
                        <strong class="ct-tabular">{{ $shipment->total_weight_kg ?? '0' }} kg</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.total_volume') }}</small>
                        <strong class="ct-tabular">{{ $shipment->total_volume_m3 ?? '0' }} {{ __('shipments.units.cubic_metre') }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('maritime.shipment_fields.vessel') }}</small>
                        <strong>
                            @if ($shipment->vessel)
                                <a href="{{ route('vessels.show', $shipment->vessel) }}">{{ $shipment->vessel->name }}</a>
                            @else
                                -
                            @endif
                        </strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('maritime.shipment_fields.voyage') }}</small>
                        <strong>
                            @if ($shipment->voyage)
                                <a href="{{ route('voyages.show', $shipment->voyage) }}">{{ $shipment->voyage->voyage_number }}</a>
                            @else
                                -
                            @endif
                        </strong>
                    </div>
                    <div class="ct-info-tile ct-field-full">
                        <small>{{ __('maritime.shipment_fields.bill_of_lading') }} / {{ __('maritime.shipment_fields.shipping_mode') }}</small>
                        <strong>{{ $shipment->bill_of_lading_number ?? '-' }} ({{ $shipment->shipping_mode ?? 'FCL' }}{{ $shipment->incoterms ? ' · ' . $shipment->incoterms : '' }})</strong>
                    </div>
                    <div class="ct-info-tile ct-field-full">
                        <small>{{ __('shipments.created_by') }}</small>
                        <strong>{{ $shipment->creator->name ?? '-' }}</strong>
                    </div>
                </div>
            </section>

            <section class="ct-m-card" style="margin-bottom:0;">
                <div class="ct-m-card-header">
                    <h3>{{ __('shipments.schedule_title') }}</h3>
                </div>
                <div class="ct-m-grid-2" style="gap:10px;">
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.departure_schedule') }}</small>
                        <strong class="ct-tabular">{{ $shipment->expected_departure_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.arrival_schedule') }}</small>
                        <strong class="ct-tabular">{{ $shipment->expected_arrival_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.latest_estimated_arrival') }}</small>
                        <strong class="ct-tabular">{{ $shipment->estimated_arrival_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.actual_departure') }}</small>
                        <strong class="ct-tabular">{{ $shipment->actual_departure_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.actual_arrival') }}</small>
                        <strong class="ct-tabular">{{ $shipment->actual_arrival_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}</strong>
                    </div>
                    <div class="ct-info-tile">
                        <small>{{ __('shipments.last_updated') }}</small>
                        <strong class="ct-tabular">{{ $shipment->updated_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}</strong>
                    </div>
                </div>
            </section>

            <section class="ct-m-card" style="margin-bottom:0;">
                <div class="ct-m-card-header">
                    <div>
                        <h3>{{ __('shipments.tracking_title') }}</h3>
                        <p>{{ __('shipments.tracking_subtitle') }}</p>
                    </div>
                </div>

                @if (in_array(auth()->user()->role, ['admin', 'operator'], true))
                    <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" style="padding:14px; margin-bottom:18px; border:1px solid var(--ct-border); border-radius:11px; background:var(--ct-surface-soft); display:flex; flex-direction:column; gap:10px;">
                        @csrf
                        <div class="ct-field">
                            <label for="event_type">{{ __('shipments.event_type') }}</label>
                            <select id="event_type" name="event_type" class="ct-select" required>
                                <option value="BOOKING">{{ __('shipments.events.BOOKING') }}</option>
                                <option value="PICKUP">{{ __('shipments.events.PICKUP') }}</option>
                                <option value="DEPARTURE">{{ __('shipments.events.DEPARTURE') }}</option>
                                <option value="ARRIVAL">{{ __('shipments.events.ARRIVAL') }}</option>
                                <option value="DELIVERY">{{ __('shipments.events.DELIVERY') }}</option>
                                <option value="INSPECTION">{{ __('shipments.events.INSPECTION') }}</option>
                                <optgroup label="{{ __('maritime.brand_subtitle') }}">
                                    <option value="BOOKING_CONFIRMED">{{ __('maritime.milestones.BOOKING_CONFIRMED') }}</option>
                                    <option value="CARGO_RECEIVED">{{ __('maritime.milestones.CARGO_RECEIVED') }}</option>
                                    <option value="LOADING">{{ __('maritime.milestones.LOADING') }}</option>
                                    <option value="VESSEL_DEPARTED">{{ __('maritime.milestones.VESSEL_DEPARTED') }}</option>
                                    <option value="PORT_ARRIVAL">{{ __('maritime.milestones.PORT_ARRIVAL') }}</option>
                                    <option value="UNLOADING">{{ __('maritime.milestones.UNLOADING') }}</option>
                                    <option value="CUSTOMS_INSPECTION">{{ __('maritime.milestones.CUSTOMS_INSPECTION') }}</option>
                                    <option value="CARGO_RELEASED">{{ __('maritime.milestones.CARGO_RELEASED') }}</option>
                                    <option value="DELIVERED">{{ __('maritime.milestones.DELIVERED') }}</option>
                                </optgroup>
                            </select>
                        </div>

                        <div class="ct-field">
                            <label for="event_at">{{ __('shipments.event_time') }}</label>
                            <input id="event_at" type="datetime-local" name="event_at" class="ct-input" value="{{ old('event_at', now()->format('Y-m-d\TH:i')) }}" required>
                        </div>

                        <div class="ct-field">
                            <label for="location_name">{{ __('shipments.location') }}</label>
                            <input id="location_name" type="text" name="location_name" class="ct-input" value="{{ old('location_name') }}" maxlength="150" placeholder="{{ __('shipments.location_placeholder') }}">
                        </div>

                        <div class="ct-field">
                            <label for="tracking_description">{{ __('shipments.event_description') }}</label>
                            <textarea id="tracking_description" name="description" rows="2" maxlength="2000" class="ct-textarea" placeholder="{{ __('shipments.description_placeholder') }}">{{ old('description') }}</textarea>
                        </div>

                        <button type="submit" class="ct-btn ct-btn-primary ct-btn-sm">{{ __('shipments.save_tracking') }}</button>
                    </form>
                @endif

                @if ($shipment->trackingEvents->isNotEmpty())
                    <div class="ct-timeline">
                        @foreach ($shipment->trackingEvents->sortBy('event_at') as $event)
                            <div class="ct-timeline-item">
                                <strong style="display:block; color:var(--ct-navy); font-size:13px;">
                                    {{ \Illuminate\Support\Facades\Lang::has('shipments.events.' . ($event->event_type ?? '')) ? __('shipments.events.' . $event->event_type) : (\Illuminate\Support\Facades\Lang::has('maritime.milestones.' . ($event->event_type ?? '')) ? __('maritime.milestones.' . $event->event_type) : __('shipments.default_activity')) }}
                                </strong>
                                <div style="margin:4px 0;">
                                    <x-ui.status-badge
                                        :status="$event->status"
                                        :label="\Illuminate\Support\Facades\Lang::has('shipments.statuses.' . ($event->status ?? '')) ? __('shipments.statuses.' . $event->status) : str_replace('_', ' ', $event->status ?? '-')"
                                    />
                                </div>
                                <p style="margin:4px 0; font-size:12px; color:var(--ct-text-muted);">{{ __('shipments.location') }}: {{ $event->location_name ?? '-' }}</p>
                                @if ($event->description)
                                    <p style="margin:4px 0; font-size:12px; color:var(--ct-navy);">{{ $event->description }}</p>
                                @endif
                                <small style="color:var(--ct-text-light); font-size:11px;">
                                    {{ $event->event_at?->locale(app()->getLocale())->translatedFormat('d M Y H:i') ?? '-' }}
                                </small>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-ui.empty-state :title="__('shipments.no_tracking')" />
                @endif
            </section>
        </aside>
    </div>
</div>

@if(auth()->user()->isAdmin() && auth()->user()->is_active)
<script>
document.getElementById('assign-operator-form')?.addEventListener('submit', async function(e) {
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
@endsection
