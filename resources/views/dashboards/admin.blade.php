@extends('layouts.app')

@section('title', __('admin.title'))
@section('header', __('admin.header'))

@section('content')
@php
    $chartLabels = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'ARRIVED', 'DELIVERED'];
    $statusDoughnutConfig = [
        'type' => 'doughnut',
        'data' => [
            'labels' => array_map(fn ($s) => __('admin.statuses.' . strtolower($s)), $chartLabels),
            'datasets' => [[
                'data' => array_map(fn ($s) => (int) ($shipmentStatusCounts[$s] ?? 0), $chartLabels),
                'backgroundColor' => ['#142B45', '#3985E8', '#F2B544', '#13A6B8', '#8066D8', '#15966B'],
                'borderWidth' => 0,
            ]],
        ],
        'options' => [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'cutout' => '64%',
            'plugins' => ['legend' => ['position' => 'bottom']],
        ],
    ];

    $trendBarConfig = [
        'type' => 'bar',
        'data' => [
            'labels' => collect($shipmentTrend)->pluck('label')->values()->all(),
            'datasets' => [[
                'label' => __('admin.shipments_unit'),
                'data' => collect($shipmentTrend)->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                'backgroundColor' => '#3985E8',
                'hoverBackgroundColor' => '#13A6B8',
                'borderRadius' => 6,
                'maxBarThickness' => 34,
            ]],
        ],
        'options' => [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ],
    ];
@endphp

<div
    class="ct-m-page"
    data-admin-dashboard
    data-locale="{{ app()->getLocale() }}"
    data-live-connected="{{ __('admin.live_connected') }}"
    data-live-unavailable="{{ __('admin.live_unavailable') }}"
    data-updated-prefix="{{ __('admin.updated_prefix') }}"
>
    <section class="ct-hero-banner" id="overview">
        <img
            src="{{ asset('images/maritime/ports/id-tanjung-priok-jakarta.jpg') }}"
            alt="Pelabuhan Tanjung Priok Jakarta"
            class="ct-hero-photo"
            aria-hidden="true"
        >
        <div class="ct-hero-copy">
            <span class="ct-hero-eyebrow">{{ __('admin.control_center') }}</span>
            <h1>{{ __('admin.welcome', ['name' => $user->name]) }}</h1>
            <p>{{ __('admin.intro') }}</p>
            <div class="ct-m-actions" style="margin-top:16px;">
                <a href="{{ route('shipments.create') }}" class="ct-btn ct-btn-primary ct-btn-sm">
                    <x-ui.icon name="plus" />
                    <span>{{ __('admin.create_shipment') }}</span>
                </a>
                <a href="{{ route('voyages.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">
                    <x-ui.icon name="voyage" />
                    <span>{{ __('maritime.menu.voyages') }}</span>
                </a>
                <span class="ct-live-pill" data-stats-updated aria-live="polite">
                    <span class="ct-live-dot" aria-hidden="true"></span>
                    <span>{{ __('admin.connecting_live') }}</span>
                </span>
            </div>
        </div>
        <img
            src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/04_Dashboard_Roles/jek-admin.png') }}"
            alt="JEK - CargoTrace Administrator Mascot"
            class="ct-hero-mascot"
        >
    </section>

    <x-jek-assistant
        role="admin"
        :user-name="$user->name"
        :metrics="['active' => $activeShipments, 'exceptions' => $openExceptions]"
        mascot-path="images/CargoTrace_JEK_Mascot_Pack/04_Dashboard_Roles/jek-admin.png"
    />

    <section class="ct-m-kpi-grid ct-kpi-cols-6" aria-label="{{ __('admin.platform_statistics') }}">
        <x-ui.kpi-card
            :label="__('admin.total_shipments')"
            :value="number_format($totalShipments)"
            :meta="__('admin.all_registered_shipments')"
            icon="shipments"
            tone="navy"
            :href="route('shipments.index')"
            stat-key="totalShipments"
        />
        <x-ui.kpi-card
            :label="__('admin.active_shipments')"
            :value="number_format($activeShipments)"
            :meta="__('admin.not_delivered_cancelled')"
            icon="voyage"
            tone="teal"
            stat-key="activeShipments"
        />
        <x-ui.kpi-card
            :label="__('admin.in_transit')"
            :value="number_format($inTransitShipments)"
            :meta="__('admin.moving_destination')"
            icon="vessel"
            tone="sky"
            stat-key="inTransitShipments"
        />
        <x-ui.kpi-card
            :label="__('admin.delivered')"
            :value="number_format($deliveredShipments)"
            :meta="__('admin.successfully_delivered')"
            icon="shipments"
            tone="emerald"
            stat-key="deliveredShipments"
        />
        <x-ui.kpi-card
            :label="__('admin.delayed')"
            :value="number_format($delayedShipments)"
            :meta="__('admin.past_estimated_arrival')"
            icon="clock"
            tone="amber"
            stat-key="delayedShipments"
        />
        <x-ui.kpi-card
            :label="__('admin.open_exceptions')"
            :value="number_format($openExceptions)"
            :meta="__('admin.open_and_progress')"
            icon="alert"
            tone="coral"
            :href="route('exceptions.index')"
            stat-key="openExceptions"
        />
    </section>

    <section class="ct-infra-strip" aria-label="{{ __('maritime.menu.master_group') }}">
        <a class="ct-infra-chip" href="{{ route('admin.users.index') }}">
            <span class="ct-kpi-icon ct-kpi-icon-violet"><x-ui.icon name="users" /></span>
            <span class="ct-infra-chip-body">
                <span class="ct-infra-chip-label">{{ __('admin.active_users') }}</span>
                <strong class="ct-infra-chip-value">{{ number_format($activeUsers) }}</strong>
            </span>
        </a>
        <a class="ct-infra-chip" href="{{ route('vessels.index') }}">
            <span class="ct-kpi-icon ct-kpi-icon-navy"><x-ui.icon name="vessel" /></span>
            <span class="ct-infra-chip-body">
                <span class="ct-infra-chip-label">{{ __('maritime.menu.vessels') }}</span>
                <strong class="ct-infra-chip-value">{{ number_format($totalVessels ?? 0) }}</strong>
            </span>
        </a>
        <a class="ct-infra-chip" href="{{ route('voyages.index') }}">
            <span class="ct-kpi-icon ct-kpi-icon-sky"><x-ui.icon name="voyage" /></span>
            <span class="ct-infra-chip-body">
                <span class="ct-infra-chip-label">{{ __('maritime.menu.voyages') }}</span>
                <strong class="ct-infra-chip-value">{{ number_format($activeVoyages ?? 0) }}</strong>
            </span>
        </a>
        <a class="ct-infra-chip" href="{{ route('ports.index') }}">
            <span class="ct-kpi-icon ct-kpi-icon-teal"><x-ui.icon name="anchor" /></span>
            <span class="ct-infra-chip-body">
                <span class="ct-infra-chip-label">{{ __('maritime.menu.ports') }}</span>
                <strong class="ct-infra-chip-value">{{ number_format($totalPorts ?? 0) }}</strong>
            </span>
        </a>
        <a class="ct-infra-chip" href="{{ route('containers.index') }}">
            <span class="ct-kpi-icon ct-kpi-icon-emerald"><x-ui.icon name="container" /></span>
            <span class="ct-infra-chip-body">
                <span class="ct-infra-chip-label">{{ __('maritime.menu.containers') }}</span>
                <strong class="ct-infra-chip-value">{{ number_format($totalContainers ?? 0) }}</strong>
            </span>
        </a>
    </section>

    <section class="ct-m-grid-2" aria-label="{{ __('admin.operational_analytics') }}">
        <article class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('admin.creation_trend') }}</h3>
                    <p>{{ __('admin.daily_last_seven_days') }}</p>
                </div>
                <span class="ct-pill ct-pill-navy">{{ __('admin.last_seven_days') }}</span>
            </div>
            <div class="ct-chart-box">
                <canvas data-maritime-chart aria-label="{{ __('admin.shipment_chart') }}" data-chart-config='@json($trendBarConfig)'></canvas>
            </div>
        </article>

        <article class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('admin.shipment_status_overview') }}</h3>
                    <p>{{ __('admin.current_distribution') }}</p>
                </div>
            </div>
            <div class="ct-m-grid-2" style="align-items:center;">
                @if (($totalShipments ?? 0) === 0)
                    <x-ui.empty-state :title="__('maritime.common.empty')" :compact="true" />
                @else
                    <div class="ct-chart-box" style="height:220px;">
                        <canvas data-maritime-chart aria-label="{{ __('admin.shipment_status_overview') }}" data-chart-config='@json($statusDoughnutConfig)'></canvas>
                    </div>
                @endif
                <div class="ct-snapshot-list">
                    <div class="ct-snapshot-row">
                        <span>{{ __('admin.in_transit') }}</span>
                        <strong>{{ number_format($inTransitShipments) }}</strong>
                    </div>
                    <div class="ct-snapshot-row">
                        <span>{{ __('admin.successfully_delivered_label') }}</span>
                        <strong>{{ number_format($deliveredShipments) }}</strong>
                    </div>
                    <div class="ct-snapshot-row">
                        <span>{{ __('admin.delayed_shipments_label') }}</span>
                        <strong>{{ number_format($delayedShipments) }}</strong>
                    </div>
                    <div class="ct-snapshot-row">
                        <span>{{ __('maritime.menu.news') }}</span>
                        <strong>{{ number_format($maritimeNewsCount ?? 0) }}</strong>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <div class="ct-m-split-main">
        <x-indonesia-shipment-map
            :shipments="$mapShipments"
            :ports="$mapPorts ?? []"
            :title="__('admin.map_title')"
            :caption="__('admin.map_caption')"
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

    <div class="ct-m-split-table">
        <section class="ct-m-card" id="shipments">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('admin.recent_shipments') }}</h3>
                    <p>{{ __('admin.latest_six_shipments') }}</p>
                </div>
                <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('admin.manage_shipments') }}</a>
            </div>

            @if ($recentShipments->isEmpty())
                <x-ui.empty-state :title="__('admin.no_shipments')" :compact="true" />
            @else
                <div class="ct-m-table-wrap">
                    <table class="ct-m-table" style="min-width:560px;">
                        <thead>
                            <tr>
                                <th>{{ __('admin.shipment_number') }}</th>
                                <th>{{ __('admin.customer') }}</th>
                                <th>{{ __('maritime.shipment_fields.vessel') }}</th>
                                <th>{{ __('admin.route') }}</th>
                                <th>{{ __('admin.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentShipments as $shipment)
                                <tr>
                                    <td>
                                        <a href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a>
                                        @if ($shipment->bill_of_lading_number)
                                            <span class="ct-subcell">{{ $shipment->bill_of_lading_number }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $shipment->customer?->name ?? '-' }}</td>
                                    <td>
                                        {{ $shipment->vessel?->name ?? ($shipment->carrier?->name ?? '-') }}
                                        @if ($shipment->voyage)
                                            <span class="ct-subcell">{{ $shipment->voyage->voyage_number }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $shipment->originLocation?->city ?? '-' }} &rarr; {{ $shipment->destinationLocation?->city ?? '-' }}
                                    </td>
                                    <td>
                                        <x-ui.status-badge
                                            :status="$shipment->current_status"
                                            :label="__('admin.statuses.' . strtolower($shipment->current_status))"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="ct-m-card" id="activities">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('admin.recent_activities') }}</h3>
                    <p>{{ __('admin.latest_six_activities') }}</p>
                </div>
            </div>

            @if ($recentActivities->isEmpty())
                <x-ui.empty-state :title="__('admin.no_activities')" :compact="true" />
            @else
                <div class="ct-m-table-wrap">
                    <table class="ct-m-table" style="min-width:320px;">
                        <thead>
                            <tr>
                                <th>{{ __('admin.activity') }}</th>
                                <th>{{ __('admin.user') }}</th>
                                <th>{{ __('admin.time') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentActivities as $activity)
                                <tr>
                                    <td>
                                        <x-ui.status-badge
                                            tone="navy"
                                            :label="\Illuminate\Support\Facades\Lang::has('admin.actions.' . $activity->action) ? __('admin.actions.' . $activity->action) : $activity->action"
                                        />
                                        <span class="ct-subcell">
                                            {{ \Illuminate\Support\Facades\Lang::has('admin.entities.' . $activity->entity_type) ? __('admin.entities.' . $activity->entity_type) : $activity->entity_type }}
                                            #{{ $activity->entity_id ?? '-' }}
                                        </span>
                                    </td>
                                    <td>{{ $activity->user?->name ?? __('admin.unknown_system') }}</td>
                                    <td class="ct-tabular">{{ $activity->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    @if (($featuredPorts ?? collect())->isNotEmpty())
        <section class="ct-m-card" aria-label="{{ __('maritime.ui.authentic_ports_gallery') }}">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('maritime.ui.authentic_ports_gallery') }}</h3>
                </div>
                <a href="{{ route('ports.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.ui.view_details_cta') }} &rarr;</a>
            </div>
            <div class="ct-fleet-gallery">
                @foreach ($featuredPorts as $featuredPort)
                    <a href="{{ route('ports.show', $featuredPort) }}" class="ct-gallery-item">
                        <x-maritime.port-photo :port="$featuredPort" variant="card" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="ct-m-card" id="management">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('admin.system_management') }}</h3>
                <p>{{ __('admin.quick_access') }}</p>
            </div>
        </div>
        <div class="ct-quick-strip">
            <a class="ct-quick-pill" href="{{ route('shipments.create') }}"><x-ui.icon name="plus" :size="14" /> {{ __('admin.create_shipment') }}</a>
            <a class="ct-quick-pill" href="{{ route('shipments.index') }}"><x-ui.icon name="shipments" :size="14" /> {{ __('admin.manage_shipments') }}</a>
            <a class="ct-quick-pill" href="{{ route('exceptions.index') }}"><x-ui.icon name="alert" :size="14" /> {{ __('admin.manage_exceptions') }}</a>
            <a class="ct-quick-pill" href="{{ route('vessels.index') }}"><x-ui.icon name="vessel" :size="14" /> {{ __('maritime.menu.vessels') }}</a>
            <a class="ct-quick-pill" href="{{ route('voyages.index') }}"><x-ui.icon name="voyage" :size="14" /> {{ __('maritime.menu.voyages') }}</a>
            <a class="ct-quick-pill" href="{{ route('ports.index') }}"><x-ui.icon name="anchor" :size="14" /> {{ __('maritime.menu.ports') }}</a>
            <a class="ct-quick-pill" href="{{ route('admin.users.index') }}"><x-ui.icon name="users" :size="14" /> {{ __('maritime.menu.users') }}</a>
            <a class="ct-quick-pill" href="{{ route('maritime-news.index') }}"><x-ui.icon name="news" :size="14" /> {{ __('maritime.menu.news') }}</a>
            <a class="ct-quick-pill" href="{{ route('notifications.index') }}"><x-ui.icon name="bell" :size="14" /> {{ __('admin.view_notifications') }}</a>
        </div>
    </section>
</div>
@endsection
