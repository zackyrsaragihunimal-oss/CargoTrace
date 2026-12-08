@extends('layouts.app')

@section('title', __('operator.title'))
@section('header', __('operator.header'))

@section('content')
<div class="ct-m-page">
    <section class="ct-hero-banner" id="overview">
        <img
            src="{{ asset('images/maritime/ports/id-tanjung-emas-semarang.jpg') }}"
            alt="Pelabuhan Tanjung Emas Semarang"
            class="ct-hero-photo"
            aria-hidden="true"
        >
        <div class="ct-hero-copy">
            <span class="ct-hero-eyebrow">{{ __('operator.hero_label') }}</span>
            <h1>{{ __('operator.welcome', ['name' => $user->name]) }}</h1>
            <p>{{ __('operator.description') }}</p>
            <div class="ct-m-actions" style="margin-top:16px;">
                <a href="{{ route('shipments.create') }}" class="ct-btn ct-btn-primary ct-btn-sm">
                    <x-ui.icon name="plus" />
                    <span>{{ __('operator.actions.create_shipment') }}</span>
                </a>
                <a href="{{ route('exceptions.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">
                    <x-ui.icon name="alert" />
                    <span>{{ __('operator.actions.manage_exceptions') }}</span>
                </a>
                <span class="ct-live-pill">{{ __('operator.access_label') }}</span>
            </div>
        </div>
        <img
            src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/04_Dashboard_Roles/jek-operator.png') }}"
            alt="JEK - CargoTrace Operator Mascot"
            class="ct-hero-mascot"
        >
    </section>

    <x-jek-assistant
        role="operator"
        :user-name="$user->name"
        :metrics="['assigned' => $assignedExceptionCount, 'open' => $openExceptionCount, 'today' => $todayTrackingCount]"
        mascot-path="images/CargoTrace_JEK_Mascot_Pack/04_Dashboard_Roles/jek-operator.png"
    />

    <section class="ct-m-kpi-grid ct-kpi-cols-4" aria-label="{{ __('operator.overview') }}">
        <x-ui.kpi-card
            :label="__('operator.stats.assigned_shipments')"
            :value="number_format($assignedShipmentCount)"
            icon="shipments"
            tone="navy"
            :href="route('shipments.index')"
        />
        <x-ui.kpi-card
            :label="__('operator.stats.active_shipments')"
            :value="number_format($activeAssignedCount)"
            icon="vessel"
            tone="sky"
        />
        <x-ui.kpi-card
            :label="__('operator.stats.delayed_shipments')"
            :value="number_format($delayedAssignedCount)"
            icon="clock"
            tone="amber"
        />
        <x-ui.kpi-card
            :label="__('operator.stats.upcoming_arrivals')"
            :value="number_format($upcomingArrivalsCount)"
            icon="anchor"
            tone="teal"
        />
        <x-ui.kpi-card
            :label="__('operator.stats.assigned_exceptions')"
            :value="number_format($assignedExceptionCount)"
            icon="alert"
            tone="navy"
            :href="route('exceptions.index')"
        />
        <x-ui.kpi-card
            :label="__('operator.stats.open_in_progress')"
            :value="number_format($openExceptionCount)"
            icon="alert"
            tone="coral"
            :href="route('exceptions.index')"
        />
        <x-ui.kpi-card
            :label="__('operator.stats.resolved_exceptions')"
            :value="number_format($resolvedExceptionCount)"
            icon="manifest"
            tone="emerald"
        />
        <x-ui.kpi-card
            :label="__('operator.stats.tracking_today')"
            :value="number_format($todayTrackingCount)"
            icon="voyage"
            tone="violet"
        />
    </section>

    <section class="ct-m-card" id="assigned-shipments">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('operator.assigned_shipments_section.title') }}</h3>
            </div>
            <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">
                {{ __('operator.actions.view_shipments') }}
            </a>
        </div>

        @if ($assignedShipments->isEmpty())
            <x-ui.empty-state :title="__('operator.assigned_shipments_section.empty')" :compact="true" />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('operator.assigned_shipments_section.shipment') }}</th>
                            <th>{{ __('operator.assigned_shipments_section.customer') }}</th>
                            <th>{{ __('maritime.shipment_fields.vessel') }}</th>
                            <th>{{ __('operator.assigned_shipments_section.route') }}</th>
                            <th>{{ __('operator.assigned_shipments_section.status') }}</th>
                            <th>{{ __('operator.assigned_shipments_section.eta') }}</th>
                            <th>{{ __('operator.assigned_shipments_section.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignedShipments as $shipment)
                            <tr>
                                <td>
                                    <a href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a>
                                </td>
                                <td>{{ $shipment->customer?->name ?? '-' }}</td>
                                <td>
                                    {{ $shipment->vessel?->name ?? ($shipment->carrier?->name ?? '-') }}
                                    @if ($shipment->voyage)
                                        <span class="ct-subcell">{{ $shipment->voyage->voyage_number }}</span>
                                    @endif
                                </td>
                                <td>{{ $shipment->originLocation?->city ?? '-' }} &rarr; {{ $shipment->destinationLocation?->city ?? '-' }}</td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$shipment->current_status"
                                        :label="__('operator.shipment_statuses.' . strtolower($shipment->current_status))"
                                    />
                                </td>
                                <td class="ct-tabular">
                                    {{ ($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)?->format('d M Y H:i') ?? '-' }}
                                </td>
                                <td>
                                    <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn ct-btn-sm ct-btn-outline">
                                        {{ __('operator.assigned_shipments_section.view') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="ct-m-split-main">
        <x-indonesia-shipment-map
            :shipments="$mapShipments"
            :ports="$mapPorts ?? []"
            :title="__('operator.map_title')"
            height="350px"
        />

        <x-maritime.ais-corridor-monitor
            :ais-overview="$aisOverview ?? null"
            :corridor-vessels="$corridorVessels ?? []"
            :can-sync="true"
        />
    </div>

    <x-maritime.news-live-feed
        :news="$latestMaritimeNews ?? collect()"
        :feed-health="$newsFeedHealth ?? null"
        :can-sync="true"
        :compact="true"
        :max-items="4"
    />

    <section class="ct-m-grid-2">
        <article class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('maritime.ui.operator_voyages_title') }}</h3>
                </div>
                <a href="{{ route('voyages.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.menu.voyages') }}</a>
            </div>

            @if (($activeVoyages ?? collect())->isEmpty())
                <x-ui.empty-state :title="__('maritime.common.empty')" />
            @else
                <div class="ct-m-table-wrap">
                    <table class="ct-m-table" style="min-width:520px;">
                        <thead>
                            <tr>
                                <th>{{ __('maritime.voyages.voyage_number') }}</th>
                                <th>{{ __('maritime.voyages.vessel') }}</th>
                                <th>{{ __('operator.assigned_shipments_section.route') }}</th>
                                <th>{{ __('maritime.common.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activeVoyages as $voyage)
                                <tr>
                                    <td><a href="{{ route('voyages.show', $voyage) }}">{{ $voyage->voyage_number }}</a></td>
                                    <td>{{ $voyage->vessel?->name ?? '-' }}</td>
                                    <td>
                                        {{ $voyage->originPort?->unlocode ?? $voyage->originPort?->code ?? $voyage->originPort?->city ?? '-' }}
                                        &rarr;
                                        {{ $voyage->destinationPort?->unlocode ?? $voyage->destinationPort?->code ?? $voyage->destinationPort?->city ?? '-' }}
                                    </td>
                                    <td>
                                        <x-ui.status-badge
                                            :status="$voyage->status"
                                            :label="__('maritime.voyages.statuses.' . $voyage->status)"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>

        <article class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('maritime.ui.operator_weather_title') }}</h3>
                </div>
                <span class="ct-pill ct-pill-sky">Open-Meteo</span>
            </div>

            @if (($hubPorts ?? collect())->isEmpty())
                <x-ui.empty-state :title="__('shipments.weather.unavailable')" />
            @else
                <div class="ct-field" style="margin-bottom:12px;">
                    <label for="operatorPortWeatherSelect">{{ __('maritime.ui.select_port_weather') }}</label>
                    <select id="operatorPortWeatherSelect" class="ct-select">
                        <option value="">-- {{ __('maritime.ui.select_port_weather') }} --</option>
                        @foreach ($hubPorts as $hubPort)
                            @php $portCode = $hubPort->unlocode ?? $hubPort->code; @endphp
                            <option value="{{ $hubPort->id }}">
                                {{ $portCode ? '[' . $portCode . '] ' : '' }}{{ $hubPort->name }} ({{ $hubPort->city }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div
                    id="operatorPortWeatherBox"
                    class="ct-weather-card"
                    data-endpoint="{{ url('/api/weather/port') }}"
                    data-loading="{{ __('maritime.ui.loading_weather') }}"
                    data-unavailable="{{ __('shipments.weather.unavailable') }}"
                    data-offline-hint="{{ __('maritime.ui.weather_offline_hint') }}"
                    data-wind-label="{{ __('shipments.weather.wind') }}"
                    data-wave-label="{{ __('maritime.ports.wave_height') }}"
                    data-humidity-label="{{ __('maritime.ports.humidity') }}"
                    data-conditions='@json(__('shipments.weather.conditions'))'
                >
                    <div class="ct-weather-main">
                        <div class="ct-weather-icon-box ct-weather-tone-offline" aria-hidden="true">
                            <x-ui.icon name="weather" :size="26" />
                        </div>
                        <div class="ct-weather-primary">
                            <div class="ct-weather-offline-title">{{ __('maritime.ui.select_port_weather') }}</div>
                            <div class="ct-weather-location">{{ __('maritime.ports.weather_title') }}</div>
                        </div>
                    </div>
                </div>
            @endif
        </article>
    </section>

    <section class="ct-m-grid-2">
        <article class="ct-m-card" id="assigned-exceptions">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('operator.exceptions.title') }}</h3>
                </div>
                <a href="{{ route('exceptions.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('operator.actions.manage_exceptions') }}</a>
            </div>

            @if ($recentAssignedExceptions->isEmpty())
                <x-ui.empty-state :title="__('operator.exceptions.empty')" :compact="true" />
            @else
                <div class="ct-m-table-wrap">
                    <table class="ct-m-table" style="min-width:520px;">
                        <thead>
                            <tr>
                                <th>{{ __('operator.exceptions.exception') }}</th>
                                <th>{{ __('operator.exceptions.shipment') }}</th>
                                <th>{{ __('operator.exceptions.severity') }}</th>
                                <th>{{ __('operator.exceptions.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentAssignedExceptions as $exception)
                                <tr>
                                    <td>
                                        <strong>{{ $exception->exception_code }}</strong>
                                        <span class="ct-subcell">{{ $exception->title }}</span>
                                    </td>
                                    <td>
                                        @if ($exception->shipment)
                                            <a href="{{ route('shipments.show', $exception->shipment) }}">{{ $exception->shipment->shipment_number }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.status-badge
                                            :status="$exception->severity"
                                            :label="__('operator.severity.' . strtolower($exception->severity))"
                                        />
                                    </td>
                                    <td>
                                        <x-ui.status-badge
                                            :status="$exception->status"
                                            :label="__('operator.exception_status.' . strtolower($exception->status))"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>

        <article class="ct-m-card" id="tracking-updates">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('operator.tracking.title') }}</h3>
                </div>
            </div>

            @if ($recentTrackingEvents->isEmpty())
                <x-ui.empty-state :title="__('operator.tracking.empty')" :compact="true" />
            @else
                <div class="ct-m-table-wrap">
                    <table class="ct-m-table" style="min-width:520px;">
                        <thead>
                            <tr>
                                <th>{{ __('operator.tracking.shipment') }}</th>
                                <th>{{ __('operator.tracking.event') }}</th>
                                <th>{{ __('operator.tracking.location') }}</th>
                                <th>{{ __('operator.tracking.event_time') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentTrackingEvents as $event)
                                <tr>
                                    <td>
                                        @if ($event->shipment)
                                            <a href="{{ route('shipments.show', $event->shipment) }}">{{ $event->shipment->shipment_number }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.status-badge
                                            tone="navy"
                                            :label="__('operator.event_types.' . strtolower($event->event_type))"
                                        />
                                    </td>
                                    <td>{{ $event->location_name }}</td>
                                    <td class="ct-tabular">{{ $event->event_at?->format('d M Y H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>
    </section>
</div>

@if (($hubPorts ?? collect())->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('operatorPortWeatherSelect');
    const box = document.getElementById('operatorPortWeatherBox');
    if (!select || !box) return;

    const escapeHtml = (val) => String(val ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');

    const conditions = (() => {
        try { return JSON.parse(box.dataset.conditions || '{}'); } catch { return {}; }
    })();

    const weatherSvg = (conditionKey) => {
        if (conditionKey === 'clear') {
            return `<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>`;
        }
        if (conditionKey === 'rain' || conditionKey === 'thunderstorm') {
            return `<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M16 14v6"/><path d="M8 14v6"/><path d="M12 16v6"/></svg>`;
        }
        return `<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/></svg>`;
    };

    const renderOffline = (portLabel) => {
        box.innerHTML = `
            <div class="ct-weather-top">
                <span class="ct-weather-eyebrow">${escapeHtml(portLabel)}</span>
            </div>
            <div class="ct-weather-main">
                <div class="ct-weather-icon-box ct-weather-tone-offline" aria-hidden="true">${weatherSvg('unknown')}</div>
                <div class="ct-weather-primary">
                    <div class="ct-weather-offline-title">${escapeHtml(box.dataset.unavailable)}</div>
                    <div class="ct-weather-location">${escapeHtml(box.dataset.offlineHint)}</div>
                </div>
            </div>
        `;
    };

    select.addEventListener('change', async () => {
        const portId = select.value;
        if (!portId) return;

        const portLabel = select.options[select.selectedIndex].textContent;
        box.innerHTML = `
            <div class="ct-weather-top"><span class="ct-weather-eyebrow">${escapeHtml(portLabel)}</span></div>
            <div class="ct-weather-skeleton" aria-label="${escapeHtml(box.dataset.loading)}">
                <div class="ct-skel-circle"></div>
                <div class="ct-skel-lines">
                    <div class="ct-skel-line" style="width:55%;"></div>
                    <div class="ct-skel-line" style="width:80%;"></div>
                </div>
            </div>
        `;

        try {
            const response = await fetch(`${box.dataset.endpoint}?port_id=${encodeURIComponent(portId)}`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();
            const weather = payload?.data?.weather || payload?.weather || payload;
            if (!response.ok || !weather?.available) {
                renderOffline(portLabel);
                return;
            }

            const condKey = weather.condition_key || 'unknown';
            const condLabel = conditions[condKey] || condKey;
            const waveHtml = weather.wave_height_m !== null && weather.wave_height_m !== undefined
                ? `<div style="display:flex; justify-content:space-between; gap:8px; font-size:12px;"><span style="color:var(--ct-text-muted);">${escapeHtml(box.dataset.waveLabel)}</span><strong class="ct-tabular" style="color:var(--ct-navy);">${escapeHtml(weather.wave_height_m)} m</strong></div>`
                : '';
            const humidityHtml = weather.humidity_pct !== null && weather.humidity_pct !== undefined
                ? `<div style="display:flex; justify-content:space-between; gap:8px; font-size:12px;"><span style="color:var(--ct-text-muted);">${escapeHtml(box.dataset.humidityLabel)}</span><strong class="ct-tabular" style="color:var(--ct-navy);">${escapeHtml(weather.humidity_pct)}%</strong></div>`
                : '';

            box.innerHTML = `
                <div class="ct-weather-top">
                    <span class="ct-weather-eyebrow">${escapeHtml(portLabel)}</span>
                    <span class="ct-pill ct-pill-navy">${escapeHtml(weather.location || portLabel)}</span>
                </div>
                <div style="display:grid; grid-template-columns:minmax(0,1.05fr) minmax(0,1fr); gap:14px; align-items:center;">
                    <div class="ct-weather-main">
                        <div class="ct-weather-icon-box ct-weather-tone-${escapeHtml(condKey)}" aria-hidden="true">${weatherSvg(condKey)}</div>
                        <div class="ct-weather-primary">
                            <strong class="ct-weather-temp ct-tabular" style="display:block; font-size:24px;">${escapeHtml(weather.temperature_c ?? '-')}&deg;C</strong>
                            <span class="ct-pill ct-pill-sky" style="margin-top:4px;">${escapeHtml(condLabel)}</span>
                        </div>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:6px; border-left:1px solid #EDF2EE; padding-left:14px;">
                        <div style="display:flex; justify-content:space-between; gap:8px; font-size:12px;">
                            <span style="color:var(--ct-text-muted);">${escapeHtml(box.dataset.windLabel)}</span>
                            <strong class="ct-tabular" style="color:var(--ct-navy);">${escapeHtml(weather.wind_speed_kmh ?? '-')} km/h${weather.wind_direction_deg !== null && weather.wind_direction_deg !== undefined ? ` (${escapeHtml(weather.wind_direction_deg)}&deg;)` : ''}</strong>
                        </div>
                        ${waveHtml}
                        ${humidityHtml}
                    </div>
                </div>
                <div style="margin-top:10px; padding-top:8px; border-top:1px solid #EDF2EE; text-align:center; font-size:11px; color:var(--ct-text-light);">
                    Update: <strong class="ct-tabular" style="color:var(--ct-text-muted);">${escapeHtml(weather.observed_at || '-')}</strong>
                </div>
            `;
        } catch {
            renderOffline(portLabel);
        }
    });
});
</script>
@endif
@endsection
