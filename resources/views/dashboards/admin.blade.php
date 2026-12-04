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
                'backgroundColor' => ['#94A3B8', '#0EA5E9', '#D97706', '#142B45', '#10B981', '#287A57'],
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
                'backgroundColor' => '#287A57',
                'hoverBackgroundColor' => '#142B45',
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
            tone="emerald"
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
            tone="amber"
            :href="route('exceptions.index')"
            stat-key="openExceptions"
        />
    </section>

    <section class="ct-m-kpi-grid ct-kpi-cols-5" aria-label="{{ __('maritime.menu.master_group') }}">
        <x-ui.kpi-card
            :label="__('admin.active_users')"
            :value="number_format($activeUsers)"
            :meta="__('admin.customers') . ': ' . number_format($totalCustomers) . ' · ' . __('admin.operators') . ': ' . number_format($totalOperators)"
            icon="users"
            tone="navy"
            :href="route('admin.users.index')"
        />
        <x-ui.kpi-card
            :label="__('maritime.menu.vessels')"
            :value="number_format($totalVessels ?? 0)"
            :meta="__('maritime.vessels.title')"
            icon="vessel"
            tone="navy"
            :href="route('vessels.index')"
        />
        <x-ui.kpi-card
            :label="__('maritime.menu.voyages')"
            :value="number_format($activeVoyages ?? 0)"
            :meta="__('maritime.voyages.title')"
            icon="voyage"
            tone="emerald"
            :href="route('voyages.index')"
        />
        <x-ui.kpi-card
            :label="__('maritime.menu.ports')"
            :value="number_format($totalPorts ?? 0)"
            :meta="__('maritime.ports.title')"
            icon="anchor"
            tone="sky"
            :href="route('ports.index')"
        />
        <x-ui.kpi-card
            :label="__('maritime.menu.containers')"
            :value="number_format($totalContainers ?? 0)"
            :meta="__('maritime.containers.title')"
            icon="container"
            tone="navy"
            :href="route('containers.index')"
        />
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
            <div class="ct-chart-box" role="img" aria-label="{{ __('admin.shipment_chart') }}">
                <canvas data-maritime-chart data-chart-config='@json($trendBarConfig)'></canvas>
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
                <div class="ct-chart-box" style="height:220px;">
                    <canvas data-maritime-chart data-chart-config='@json($statusDoughnutConfig)'></canvas>
                </div>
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

    <x-indonesia-shipment-map
        :shipments="$mapShipments"
        :title="__('admin.map_title')"
        :caption="__('admin.map_caption')"
        height="330px"
    />

    <section class="ct-m-card" id="shipments">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('admin.recent_shipments') }}</h3>
                <p>{{ __('admin.latest_six_shipments') }}</p>
            </div>
            <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('admin.manage_shipments') }}</a>
        </div>

        @if ($recentShipments->isEmpty())
            <x-ui.empty-state :title="__('admin.no_shipments')" />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.shipment_number') }}</th>
                            <th>{{ __('admin.customer') }}</th>
                            <th>{{ __('maritime.shipment_fields.vessel') }}</th>
                            <th>{{ __('admin.route') }}</th>
                            <th>{{ __('admin.status') }}</th>
                            <th>{{ __('admin.created') }}</th>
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
                                <td class="ct-tabular">{{ $shipment->created_at?->format('d M Y') ?? '-' }}</td>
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
            <x-ui.empty-state :title="__('admin.no_activities')" />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.activity') }}</th>
                            <th>{{ __('admin.user') }}</th>
                            <th>{{ __('admin.entity') }}</th>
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
                                </td>
                                <td>{{ $activity->user?->name ?? __('admin.unknown_system') }}</td>
                                <td>
                                    {{ \Illuminate\Support\Facades\Lang::has('admin.entities.' . $activity->entity_type) ? __('admin.entities.' . $activity->entity_type) : $activity->entity_type }}
                                    #{{ $activity->entity_id ?? '-' }}
                                </td>
                                <td class="ct-tabular">{{ $activity->created_at?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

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
        <div class="ct-quick-grid">
            <a class="ct-quick-link" href="{{ route('shipments.create') }}">
                <span>
                    <strong>{{ __('admin.create_shipment') }}</strong>
                    <small>{{ __('admin.create_shipment_desc') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('shipments.index') }}">
                <span>
                    <strong>{{ __('admin.manage_shipments') }}</strong>
                    <small>{{ __('admin.review_shipments') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('exceptions.index') }}">
                <span>
                    <strong>{{ __('admin.manage_exceptions') }}</strong>
                    <small>{{ __('admin.review_exceptions') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('vessels.index') }}">
                <span>
                    <strong>{{ __('maritime.menu.vessels') }}</strong>
                    <small>{{ __('maritime.vessels.subtitle') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('voyages.index') }}">
                <span>
                    <strong>{{ __('maritime.menu.voyages') }}</strong>
                    <small>{{ __('maritime.voyages.subtitle') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('ports.index') }}">
                <span>
                    <strong>{{ __('maritime.menu.ports') }}</strong>
                    <small>{{ __('maritime.ports.subtitle') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('admin.users.index') }}">
                <span>
                    <strong>{{ __('maritime.menu.users') }}</strong>
                    <small>{{ __('maritime.users.subtitle') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('maritime-news.index') }}">
                <span>
                    <strong>{{ __('maritime.menu.news') }}</strong>
                    <small>{{ __('maritime.news.subtitle') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
            <a class="ct-quick-link" href="{{ route('notifications.index') }}">
                <span>
                    <strong>{{ __('admin.view_notifications') }}</strong>
                    <small>{{ __('admin.open_notification_center') }}</small>
                </span>
                <x-ui.icon name="arrow-right" />
            </a>
        </div>
    </section>
</div>
@endsection
