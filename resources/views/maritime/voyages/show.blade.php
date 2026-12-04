@extends('layouts.app')

@section('title', $voyage->voyage_number)
@section('header', __('maritime.voyages.detail_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ $voyage->service_lane ?? __('maritime.menu.voyages') }}</span>
            <h1 class="ct-m-title">{{ $voyage->voyage_number }}</h1>
            <p class="ct-m-subtitle">
                {{ $voyage->originPort?->city ?? '-' }} &rarr; {{ $voyage->destinationPort?->city ?? '-' }}
                &middot; {{ $voyage->vessel?->name ?? '-' }}
            </p>
        </div>
        <div class="ct-m-actions">
            <a href="{{ route('voyages.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('voyages.edit', $voyage) }}" class="ct-btn ct-btn-navy">{{ __('maritime.common.edit') }}</a>
            @endif
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('voyages.destroy', $voyage) }}" onsubmit="return confirm('{{ __('maritime.common.confirm_delete') }}');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ct-btn ct-btn-danger">{{ __('maritime.common.delete') }}</button>
                </form>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="ct-alert ct-alert-error">{{ $errors->first() }}</div>
    @endif

    <div class="ct-m-kpi-grid">
        <div class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.voyages.vessel') }}</span>
            <strong class="ct-m-kpi-value" style="font-size:18px;">
                @if ($voyage->vessel)
                    <a href="{{ route('vessels.show', $voyage->vessel) }}">{{ $voyage->vessel->name }}</a>
                @else
                    -
                @endif
            </strong>
            <span class="ct-m-kpi-meta">{{ $voyage->carrier?->name ?? '-' }}</span>
        </div>
        <div class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.voyages.scheduled_departure') }}</span>
            <strong class="ct-m-kpi-value" style="font-size:18px;">{{ $voyage->scheduled_departure_at?->format('d M Y H:i') ?? '-' }}</strong>
        </div>
        <div class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.voyages.estimated_arrival') }}</span>
            <strong class="ct-m-kpi-value" style="font-size:18px;">{{ optional($voyage->estimated_arrival_at ?? $voyage->scheduled_arrival_at)->format('d M Y H:i') ?? '-' }}</strong>
        </div>
        <div class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.common.status') }}</span>
            <strong class="ct-m-kpi-value" style="font-size:18px;">{{ __('maritime.voyages.statuses.' . $voyage->status) }}</strong>
        </div>
    </div>

    <div class="ct-m-card">
        <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.stops_title') }}</h3></div>
        <div class="ct-m-table-wrap">
            <table class="ct-m-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('maritime.ports.name') }}</th>
                        <th>Type</th>
                        <th>{{ __('maritime.common.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($voyage->stops as $stop)
                        <tr>
                            <td>{{ $stop->stop_order }}</td>
                            <td>
                                @if ($stop->port)
                                    <a href="{{ route('ports.show', $stop->port) }}">{{ $stop->port->name }} ({{ $stop->port->city }})</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td><span class="ct-pill ct-pill-navy">{{ $stop->stop_type }}</span></td>
                            <td><span class="ct-pill">{{ $stop->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="ct-m-card">
        <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.attached_shipments') }}</h3></div>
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
                    @forelse ($shipments as $shipment)
                        <tr>
                            <td><a href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a></td>
                            <td>{{ $shipment->customer?->name ?? '-' }}</td>
                            <td>{{ $shipment->originLocation?->city ?? '-' }} &rarr; {{ $shipment->destinationLocation?->city ?? '-' }}</td>
                            <td><span class="ct-pill">{{ __('shipments.statuses.' . $shipment->current_status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
