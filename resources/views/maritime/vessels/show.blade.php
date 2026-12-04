@extends('layouts.app')

@section('title', $vessel->name)
@section('header', __('maritime.vessels.detail_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ $vessel->imo_number }} &middot; {{ __('maritime.vessels.types.' . $vessel->vessel_type) }}</span>
            <h1 class="ct-m-title">{{ $vessel->name }}</h1>
            <p class="ct-m-subtitle">{{ $vessel->carrier?->name ?? '-' }} &middot; {{ $vessel->flag_country ?? '-' }}</p>
        </div>
        <div class="ct-m-actions">
            <a href="{{ route('vessels.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('vessels.edit', $vessel) }}" class="ct-btn ct-btn-navy">{{ __('maritime.common.edit') }}</a>
                <form method="POST" action="{{ route('vessels.destroy', $vessel) }}" onsubmit="return confirm('{{ __('maritime.common.confirm_delete') }}');">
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
            <span class="ct-m-kpi-label">{{ __('maritime.vessels.capacity_teu') }}</span>
            <strong class="ct-m-kpi-value">{{ $vessel->capacity_teu ? number_format($vessel->capacity_teu) : '-' }}</strong>
        </div>
        <div class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.vessels.deadweight_tonnage') }}</span>
            <strong class="ct-m-kpi-value">{{ $vessel->deadweight_tonnage ? number_format((float) $vessel->deadweight_tonnage) : '-' }}</strong>
        </div>
        <div class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.vessels.service_speed_knots') }}</span>
            <strong class="ct-m-kpi-value">{{ $vessel->service_speed_knots ? $vessel->service_speed_knots . ' kn' : '-' }}</strong>
        </div>
        <div class="ct-m-kpi">
            <span class="ct-m-kpi-label">{{ __('maritime.vessels.operational_status') }}</span>
            <strong class="ct-m-kpi-value" style="font-size:18px;">{{ __('maritime.vessels.statuses.' . $vessel->operational_status) }}</strong>
        </div>
    </div>

    <div class="ct-m-card">
        <div class="ct-m-card-header">
            <div>
                <h3>{{ __('maritime.ais.title') }}</h3>
                <span>{{ $aisStatus['source_provider'] ?? '-' }}</span>
            </div>
            <div class="ct-m-actions">
                <span class="ct-pill {{ $aisStatus['feed_status'] === 'LIVE' ? '' : ($aisStatus['feed_status'] === 'DELAYED' ? 'ct-pill-amber' : 'ct-pill-slate') }}">
                    {{ __('maritime.ais.statuses.' . ($aisStatus['feed_status'] ?? 'UNAVAILABLE')) }}
                </span>
                @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                    <form method="POST" action="{{ route('vessels.ais-refresh', $vessel) }}">
                        @csrf
                        <button type="submit" class="ct-btn ct-btn-sm ct-btn-primary">{{ __('maritime.ais.refresh') }}</button>
                    </form>
                @endif
            </div>
        </div>

        @if (!empty($aisStatus['is_mock']))
            <div class="ct-alert ct-alert-info">{{ __('maritime.ais.mock_disclaimer') }}</div>
        @elseif (($aisStatus['status_reason'] ?? '') === 'AWAITING_API_KEY')
            <div class="ct-alert ct-alert-warning">{{ __('maritime.ais.awaiting_api_key') }}</div>
        @endif

        @if (!empty($aisStatus['available']))
            <div class="ct-m-grid-3">
                <div><strong>{{ __('maritime.ais.coordinates') }}:</strong><br>{{ $aisStatus['latitude'] }}, {{ $aisStatus['longitude'] }}</div>
                <div><strong>{{ __('maritime.ais.speed_course') }}:</strong><br>{{ $aisStatus['speed_knots'] ?? '-' }} kn / {{ $aisStatus['course_deg'] ?? '-' }}&deg;</div>
                <div><strong>{{ __('maritime.ais.nav_status') }}:</strong><br>{{ $aisStatus['nav_status'] ?? '-' }}</div>
                <div><strong>{{ __('maritime.ais.observed_at') }}:</strong><br>{{ $aisStatus['observed_at'] ?? '-' }}</div>
            </div>
        @else
            <div class="ct-m-empty">{{ __('maritime.ais.unavailable_notice') }}</div>
        @endif
    </div>

    <div class="ct-m-card">
        <div class="ct-m-card-header">
            <h3>{{ __('maritime.vessels.active_voyages') }}</h3>
        </div>
        <div class="ct-m-table-wrap">
            <table class="ct-m-table">
                <thead>
                    <tr>
                        <th>{{ __('maritime.voyages.voyage_number') }}</th>
                        <th>{{ __('maritime.voyages.service_lane') }}</th>
                        <th>{{ __('maritime.voyages.origin_port') }}</th>
                        <th>{{ __('maritime.voyages.destination_port') }}</th>
                        <th>{{ __('maritime.voyages.scheduled_departure') }}</th>
                        <th>{{ __('maritime.common.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vessel->voyages as $voyage)
                        <tr>
                            <td><a href="{{ route('voyages.show', $voyage) }}">{{ $voyage->voyage_number }}</a></td>
                            <td>{{ $voyage->service_lane ?? '-' }}</td>
                            <td>{{ $voyage->originPort?->city ?? '-' }}</td>
                            <td>{{ $voyage->destinationPort?->city ?? '-' }}</td>
                            <td>{{ $voyage->scheduled_departure_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td><span class="ct-pill">{{ __('maritime.voyages.statuses.' . $voyage->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
