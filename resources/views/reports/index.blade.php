@extends('layouts.app')

@section('title', __('maritime.reports.title'))
@section('header', __('maritime.reports.title'))

@section('content')
@php
    $exportParams = array_filter([
        'search' => $filters['search'] ?? '',
        'status' => $filters['status'] ?? '',
        'carrier_id' => $filters['carrier_id'] ?? '',
        'dataset' => ($filters['dataset'] ?? 'all') !== 'all' ? $filters['dataset'] : '',
        'date_from' => $filters['date_from'] ?? '',
        'date_to' => $filters['date_to'] ?? '',
        'delayed' => ! empty($filters['delayed']) ? '1' : '',
    ], fn ($v) => $v !== '' && $v !== null);
@endphp

<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.reports.eyebrow')"
        :title="__('maritime.reports.title')"
        :subtitle="__('maritime.reports.subtitle')"
    >
        <x-slot:actions>
            <a href="{{ route('reports.export.csv', $exportParams) }}" class="ct-btn ct-btn-primary ct-btn-sm">
                {{ __('maritime.reports.export_csv') }}
            </a>
            <a href="{{ route('reports.export.pdf', $exportParams) }}" class="ct-btn ct-btn-navy ct-btn-sm">
                {{ __('maritime.reports.export_pdf') }}
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-kpi-grid ct-kpi-cols-5">
        <x-ui.kpi-card
            :label="__('maritime.reports.kpi_total')"
            :value="number_format($kpis['total'])"
            icon="shipments"
            tone="navy"
        />
        <x-ui.kpi-card
            :label="__('maritime.reports.kpi_in_transit')"
            :value="number_format($kpis['in_transit'])"
            icon="vessel"
            tone="teal"
        />
        <x-ui.kpi-card
            :label="__('maritime.reports.kpi_delivered')"
            :value="number_format($kpis['delivered'])"
            icon="voyage"
            tone="emerald"
        />
        <x-ui.kpi-card
            :label="__('maritime.reports.kpi_delayed')"
            :value="number_format($kpis['delayed'])"
            icon="clock"
            tone="amber"
        />
        <x-ui.kpi-card
            :label="__('maritime.reports.kpi_containers')"
            :value="number_format($kpis['containers'])"
            icon="container"
            tone="sky"
        />
    </section>

    <section class="ct-m-card">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('maritime.reports.table_title') }}</h3>
                <p>{{ __('maritime.reports.table_subtitle') }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="ct-m-filter-bar" style="margin-bottom:16px;">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                class="ct-input"
                placeholder="{{ __('maritime.reports.search_placeholder') }}"
                style="min-width:210px;"
            >

            <select name="status" class="ct-select">
                <option value="">{{ __('maritime.reports.all_statuses') }}</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st }}" @selected($filters['status'] === $st)>
                        {{ __('shipments.statuses.' . $st) }}
                    </option>
                @endforeach
            </select>

            <select name="carrier_id" class="ct-select">
                <option value="">{{ __('maritime.reports.all_carriers') }}</option>
                @foreach ($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>
                        {{ $carrier->name }}
                    </option>
                @endforeach
            </select>

            <select name="dataset" class="ct-select">
                <option value="all" @selected($filters['dataset'] === 'all')>{{ __('maritime.reports.dataset_all') }}</option>
                <option value="operational" @selected($filters['dataset'] === 'operational')>{{ __('maritime.reports.dataset_operational') }}</option>
                <option value="demo" @selected($filters['dataset'] === 'demo')>{{ __('maritime.reports.dataset_demo') }}</option>
            </select>

            <input
                type="date"
                name="date_from"
                value="{{ $filters['date_from'] }}"
                class="ct-input"
                aria-label="{{ __('maritime.reports.date_from') }}"
            >

            <input
                type="date"
                name="date_to"
                value="{{ $filters['date_to'] }}"
                class="ct-input"
                aria-label="{{ __('maritime.reports.date_to') }}"
            >

            <label class="ct-remember" style="padding:6px 10px;">
                <input type="checkbox" name="delayed" value="1" @checked(!empty($filters['delayed']))>
                <span>{{ __('maritime.reports.delayed_only') }}</span>
            </label>

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.reports.filter_button') }}</button>

            @if (!empty($exportParams))
                <a href="{{ route('reports.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($shipments->isEmpty())
            <x-ui.empty-state
                :title="__('maritime.reports.empty')"
                mascot="images/CargoTrace_JEK_Mascot_Pack/06_Empty_States_System/jek-searching.png"
            />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('maritime.reports.col_shipment') }}</th>
                            <th>{{ __('maritime.reports.col_customer') }}</th>
                            <th>{{ __('maritime.reports.col_route') }}</th>
                            <th>{{ __('maritime.reports.col_vessel') }}</th>
                            <th>{{ __('maritime.reports.col_status') }}</th>
                            <th>{{ __('maritime.reports.col_delay') }}</th>
                            <th>{{ __('maritime.reports.col_eta') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shipments as $shipment)
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                        <a href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a>
                                        <span class="ct-data-tag {{ $shipment->isDemoRecord() ? 'ct-data-tag-demo' : 'ct-data-tag-operational' }}">
                                            {{ $shipment->isDemoRecord() ? __('maritime.common.demo_data') : __('maritime.common.operational_data') }}
                                        </span>
                                    </div>
                                    <span class="ct-subcell">{{ $shipment->cargo_type }}</span>
                                </td>
                                <td>{{ $shipment->customer->name ?? '-' }}</td>
                                <td>
                                    <strong>{{ $shipment->originLocation->city ?? '-' }} &rarr; {{ $shipment->destinationLocation->city ?? '-' }}</strong>
                                    <span class="ct-subcell">{{ $shipment->originLocation->unlocode ?? '-' }} &rarr; {{ $shipment->destinationLocation->unlocode ?? '-' }}</span>
                                </td>
                                <td>
                                    <strong>{{ $shipment->vessel->name ?? '-' }}</strong>
                                    <span class="ct-subcell">{{ $shipment->carrier->name ?? '-' }}</span>
                                </td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$shipment->current_status"
                                        :label="__('shipments.statuses.' . $shipment->current_status)"
                                    />
                                </td>
                                <td class="ct-tabular">{{ (int) $shipment->delay_minutes }} mnt</td>
                                <td class="ct-tabular">{{ optional($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
