@extends('layouts.app')

@section('title', $voyage->voyage_number)
@section('header', __('maritime.voyages.detail_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="$voyage->service_lane ?? __('maritime.menu.voyages')"
        :title="$voyage->voyage_number"
        :subtitle="($voyage->originPort?->city ?? '-') . ' → ' . ($voyage->destinationPort?->city ?? '-') . ' · ' . ($voyage->vessel?->name ?? '-')"
    >
        <x-slot:actions>
            <a href="{{ route('voyages.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('voyages.edit', $voyage) }}" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.edit') }}</a>
            @endif
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('voyages.destroy', $voyage) }}" data-confirm-message="{{ __('maritime.common.confirm_delete') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ct-btn ct-btn-danger ct-btn-sm">{{ __('maritime.common.delete') }}</button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-kpi-grid">
        <article class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.voyages.vessel') }}</span>
            <div style="display:flex; align-items:center; gap:10px; margin-top:4px;">
                <x-maritime.vessel-visual :vessel="$voyage->vessel" variant="thumb" />
                <div style="min-width:0;">
                    <strong class="ct-m-kpi-value" style="font-size:17px;">
                        @if ($voyage->vessel)
                            <a href="{{ route('vessels.show', $voyage->vessel) }}">{{ $voyage->vessel->name }}</a>
                        @else
                            -
                        @endif
                    </strong>
                    <span class="ct-m-kpi-meta">{{ $voyage->carrier?->name ?? '-' }}</span>
                </div>
            </div>
        </article>
        <x-ui.kpi-card
            :label="__('maritime.voyages.scheduled_departure')"
            :value="$voyage->scheduled_departure_at?->format('d M Y H:i') ?? '-'"
            icon="clock"
            tone="navy"
        />
        <x-ui.kpi-card
            :label="__('maritime.voyages.estimated_arrival')"
            :value="optional($voyage->estimated_arrival_at ?? $voyage->scheduled_arrival_at)->format('d M Y H:i') ?? '-'"
            icon="anchor"
            tone="emerald"
        />
        <article class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.common.status') }}</span>
            <div style="margin-top:8px;">
                <x-ui.status-badge :status="$voyage->status" :label="__('maritime.voyages.statuses.' . $voyage->status)" />
            </div>
        </article>
    </section>

    <x-maritime.sailing-animation context="voyage" />

    <x-maritime.ais-card
        :vessel="$voyage->vessel"
        :ais-status="$aisStatus"
        :can-refresh="auth()->user()->isAdmin() || auth()->user()->isOperator()"
    />

    <section class="ct-m-card">
        <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.stops_title') }}</h3></div>
        @if ($voyage->stops->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" :compact="true" />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('maritime.ports.name') }}</th>
                            <th>{{ __('maritime.ports.location_type') }}</th>
                            <th>{{ __('maritime.common.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($voyage->stops as $stop)
                            <tr>
                                <td class="ct-tabular">{{ $stop->stop_order }}</td>
                                <td>
                                    @if ($stop->port)
                                        <a href="{{ route('ports.show', $stop->port) }}">{{ $stop->port->name }} ({{ $stop->port->city }})</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td><x-ui.status-badge tone="navy" :label="$stop->stop_type" /></td>
                                <td><x-ui.status-badge :status="$stop->status" :label="$stop->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="ct-m-card">
        <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.attached_shipments') }}</h3></div>
        @if ($shipments->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" :compact="true" />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('shipments.columns.shipment') }}</th>
                            <th>{{ __('shipments.columns.customer') }}</th>
                            <th>{{ __('shipments.columns.route') }}</th>
                            <th>{{ __('shipments.columns.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shipments as $shipment)
                            <tr>
                                <td><a href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a></td>
                                <td>{{ $shipment->customer?->name ?? '-' }}</td>
                                <td>{{ $shipment->originLocation?->city ?? '-' }} &rarr; {{ $shipment->destinationLocation?->city ?? '-' }}</td>
                                <td><x-ui.status-badge :status="$shipment->current_status" :label="__('shipments.statuses.' . $shipment->current_status)" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
