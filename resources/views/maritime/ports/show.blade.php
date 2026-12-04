@extends('layouts.app')

@section('title', $port->name)
@section('header', __('maritime.ports.detail_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ $port->unlocode ?? $port->code ?? $port->location_type }}</span>
            <h1 class="ct-m-title">{{ $port->name }}</h1>
            <p class="ct-m-subtitle">{{ $port->city }}, {{ $port->country }} ({{ $port->latitude ?? '-' }}, {{ $port->longitude ?? '-' }})</p>
        </div>
        <div class="ct-m-actions">
            <a href="{{ route('ports.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('ports.edit', $port) }}" class="ct-btn ct-btn-navy">{{ __('maritime.common.edit') }}</a>
                <form method="POST" action="{{ route('ports.destroy', $port) }}" onsubmit="return confirm('{{ __('maritime.common.confirm_delete') }}');">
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

    <div class="ct-m-card">
        <div class="ct-m-card-header">
            <h3>{{ __('maritime.ports.weather_title') }}</h3>
            <span>{{ $weather['observed_at'] ?? '-' }}</span>
        </div>

        @if (!empty($weather) && !empty($weather['available']))
            <div class="ct-m-kpi-grid" style="margin-bottom:0;">
                <div class="ct-m-kpi">
                    <span class="ct-m-kpi-label">{{ __('shipments.weather.temperature') }}</span>
                    <strong class="ct-m-kpi-value" style="font-size:22px;">{{ $weather['temperature_c'] }} &deg;C</strong>
                    <span class="ct-m-kpi-meta">{{ __('shipments.weather.conditions.' . ($weather['condition_key'] ?? 'unknown')) }}</span>
                </div>
                <div class="ct-m-kpi">
                    <span class="ct-m-kpi-label">{{ __('shipments.weather.wind') }}</span>
                    <strong class="ct-m-kpi-value" style="font-size:22px;">{{ $weather['wind_speed_kmh'] ?? '-' }} km/h</strong>
                    <span class="ct-m-kpi-meta">{{ __('maritime.ports.wind_direction') }}: {{ $weather['wind_direction_deg'] ?? '-' }}&deg;</span>
                </div>
                <div class="ct-m-kpi">
                    <span class="ct-m-kpi-label">{{ __('maritime.ports.wave_height') }}</span>
                    <strong class="ct-m-kpi-value" style="font-size:22px;">{{ $weather['wave_height_m'] !== null ? $weather['wave_height_m'] . ' m' : '-' }}</strong>
                    <span class="ct-m-kpi-meta">{{ __('maritime.ports.precipitation') }}: {{ $weather['precipitation_mm'] ?? 0 }} mm</span>
                </div>
            </div>
        @else
            <div class="ct-alert ct-alert-warning" style="margin-bottom:0;">{{ __('shipments.weather.unavailable') }}</div>
        @endif
    </div>

    <div class="ct-m-grid-2">
        <div class="ct-m-card">
            <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.origin_port') }}</h3></div>
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead><tr><th>{{ __('maritime.voyages.voyage_number') }}</th><th>{{ __('maritime.voyages.vessel') }}</th><th>{{ __('maritime.voyages.destination_port') }}</th></tr></thead>
                    <tbody>
                        @forelse ($port->originVoyages as $v)
                            <tr>
                                <td><a href="{{ route('voyages.show', $v) }}">{{ $v->voyage_number }}</a></td>
                                <td>{{ $v->vessel?->name ?? '-' }}</td>
                                <td>{{ $v->destinationPort?->city ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ct-m-card">
            <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.destination_port') }}</h3></div>
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead><tr><th>{{ __('maritime.voyages.voyage_number') }}</th><th>{{ __('maritime.voyages.vessel') }}</th><th>{{ __('maritime.voyages.origin_port') }}</th></tr></thead>
                    <tbody>
                        @forelse ($port->destinationVoyages as $v)
                            <tr>
                                <td><a href="{{ route('voyages.show', $v) }}">{{ $v->voyage_number }}</a></td>
                                <td>{{ $v->vessel?->name ?? '-' }}</td>
                                <td>{{ $v->originPort?->city ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
