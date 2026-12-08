@extends('layouts.app')

@section('title', __('customer.dashboard'))
@section('header', __('customer.dashboard'))

@section('content')
@php
    $statusChartLabels = array_keys($shipmentStatusCounts->toArray());
    $customerChartConfig = [
        'type' => 'doughnut',
        'data' => [
            'labels' => array_map(fn ($s) => __('customer.statuses.' . $s), $statusChartLabels),
            'datasets' => [[
                'data' => array_values($shipmentStatusCounts->map(fn ($v) => (int) $v)->toArray()),
                'backgroundColor' => ['#142B45', '#15966B', '#3985E8', '#13A6B8', '#F2B544', '#8066D8', '#E56D65'],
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
    $totalStatusBase = max(1, (int) $totalShipments);
@endphp

<div class="ct-m-page">
    <section class="ct-hero-banner" id="overview">
        <img
            src="{{ asset('images/maritime/ports/id-tanjung-perak-surabaya.jpg') }}"
            alt="Pelabuhan Tanjung Perak Surabaya"
            class="ct-hero-photo"
            aria-hidden="true"
        >
        <div class="ct-hero-copy">
            <span class="ct-hero-eyebrow">{{ __('customer.dashboard') }}</span>
            <h1>{{ __('customer.welcome', ['name' => $user->name]) }}</h1>
            <p>{{ __('customer.welcome_description') }}</p>
            <div class="ct-m-actions" style="margin-top:16px;">
                <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-primary ct-btn-sm">
                    <x-ui.icon name="shipments" />
                    <span>{{ __('customer.view_all_shipments') }}</span>
                </a>
                <a href="{{ route('notifications.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">
                    <x-ui.icon name="bell" />
                    <span>{{ __('customer.view_all_notifications') }}</span>
                </a>
            </div>
        </div>
        <img
            src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/04_Dashboard_Roles/jek-customer.png') }}"
            alt="JEK - CargoTrace Customer Mascot"
            class="ct-hero-mascot"
        >
    </section>

    <x-jek-assistant
        role="customer"
        :user-name="$user->name"
        :metrics="['total' => $totalShipments, 'active' => $activeShipments, 'unread' => $unreadNotifications]"
        mascot-path="images/CargoTrace_JEK_Mascot_Pack/04_Dashboard_Roles/jek-customer.png"
    />

    <section class="ct-m-kpi-grid ct-kpi-cols-5" aria-label="{{ __('customer.overview') }}">
        <x-ui.kpi-card
            :label="__('customer.total_shipments')"
            :value="number_format($totalShipments)"
            icon="shipments"
            tone="navy"
            :href="route('shipments.index')"
        />
        <x-ui.kpi-card
            :label="__('customer.active_shipments')"
            :value="number_format($activeShipments)"
            icon="voyage"
            tone="teal"
        />
        <x-ui.kpi-card
            :label="__('customer.delivered_shipments')"
            :value="number_format($deliveredShipments)"
            icon="vessel"
            tone="emerald"
        />
        <x-ui.kpi-card
            :label="__('customer.open_exceptions')"
            :value="number_format($openExceptions)"
            icon="alert"
            tone="coral"
            :href="route('exceptions.index')"
        />
        <x-ui.kpi-card
            :label="__('customer.unread_notifications')"
            :value="number_format($unreadNotifications)"
            icon="bell"
            tone="violet"
            :href="route('notifications.index')"
        />
    </section>

    <section class="ct-m-grid-2">
        <article class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('customer.shipment_status') }}</h3>
                </div>
            </div>

            @if ($shipmentStatusCounts->isEmpty())
                <x-ui.empty-state :title="__('customer.no_status')" :compact="true" />
            @else
            <div class="ct-chart-box" style="height:210px; margin-bottom:14px;">
                    <canvas data-maritime-chart aria-label="{{ __('customer.shipment_status') }}" data-chart-config='@json($customerChartConfig)'></canvas>
                </div>
                <div class="ct-status-bars">
                    @foreach ($shipmentStatusCounts as $status => $total)
                        <div>
                            <div class="ct-status-row-head">
                                <span>{{ __('customer.statuses.' . $status) }}</span>
                                <span class="ct-tabular">{{ $total }}</span>
                            </div>
                            <div class="ct-status-track">
                                <div class="ct-status-fill" style="width: {{ min(100, (int) round(($total / $totalStatusBase) * 100)) }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>

        <article class="ct-m-card" id="notifications">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('customer.recent_notifications') }}</h3>
                </div>
                <a href="{{ route('notifications.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">
                    {{ __('customer.view_all_notifications') }}
                </a>
            </div>

            <div data-customer-notification-list>
                @if ($recentNotifications->isEmpty())
                    <div class="ct-empty-box" data-customer-notification-empty style="padding:26px 14px;">
                        <p>{{ __('customer.no_notifications') }}</p>
                    </div>
                @else
                    @foreach ($recentNotifications as $notification)
                        <article class="ct-customer-notification" data-notification-id="{{ $notification->id }}">
                            <h3>
                                <span>{{ $notification->title }}</span>
                                @if (!$notification->read_at)
                                    <span class="ct-customer-pill">{{ __('customer.unread') }}</span>
                                @endif
                            </h3>
                            <p>{{ $notification->message }}</p>
                            <small>
                                {{ $notification->created_at?->format('d M Y H:i') ?? '-' }}
                                @if ($notification->shipment)
                                    &middot; {{ __('customer.shipment_label') }}: {{ $notification->shipment->shipment_number }}
                                @endif
                            </small>
                        </article>
                    @endforeach
                @endif

                <div class="ct-customer-actions">
                    <a href="{{ route('notifications.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('customer.view_all_notifications') }}</a>
                    <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-sm ct-btn-primary">{{ __('customer.view_all_shipments') }}</a>
                </div>
            </div>
        </article>
    </section>

    <div class="ct-alert {{ ($aisDriverMode ?? 'mock') === 'mock' ? 'ct-alert-info' : 'ct-alert-success' }}">
        {{ ($aisDriverMode ?? 'mock') === 'mock' ? __('maritime.ais.customer_mock_notice') : __('maritime.ais.customer_real_notice') }}
    </div>

    <x-indonesia-shipment-map
        :shipments="$mapShipments"
        :ports="$mapPorts ?? []"
        :title="__('customer.map_title')"
        height="320px"
    />

    <x-maritime.news-live-feed
        :news="$latestMaritimeNews ?? collect()"
        :feed-health="$newsFeedHealth ?? null"
        :can-sync="false"
        :compact="true"
        :max-items="4"
    />

    <section class="ct-m-card" id="my-shipments">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('customer.recent_shipments') }}</h3>
            </div>
            <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-sm ct-btn-outline">
                {{ __('customer.view_all_shipments') }}
            </a>
        </div>

        @if ($recentShipments->isEmpty())
            <x-ui.empty-state :title="__('customer.no_shipments')" :compact="true" />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('customer.shipment_number') }}</th>
                            <th>{{ __('customer.cargo') }}</th>
                            <th>{{ __('maritime.shipment_fields.vessel') }}</th>
                            <th>{{ __('customer.route') }}</th>
                            <th>{{ __('customer.carrier') }}</th>
                            <th>{{ __('customer.status') }}</th>
                            <th>{{ __('customer.detail') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentShipments as $shipment)
                            <tr>
                                <td>
                                    <a href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a>
                                </td>
                                <td>{{ $shipment->cargo_type }}</td>
                                <td>
                                    {{ $shipment->vessel?->name ?? '-' }}
                                    @if ($shipment->voyage)
                                        <span class="ct-subcell">{{ $shipment->voyage->voyage_number }}</span>
                                    @endif
                                </td>
                                <td>{{ $shipment->originLocation?->city ?? '-' }} &rarr; {{ $shipment->destinationLocation?->city ?? '-' }}</td>
                                <td>{{ $shipment->carrier?->name ?? '-' }}</td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$shipment->current_status"
                                        :label="__('customer.statuses.' . $shipment->current_status)"
                                    />
                                </td>
                                <td>
                                    <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('customer.view') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
