@extends('layouts.app')

@section('title', __('maritime.voyages.title'))
@section('header', __('maritime.voyages.title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.brand_subtitle') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.voyages.title') }}</h1>
            <p class="ct-m-subtitle">{{ __('maritime.voyages.subtitle') }}</p>
        </div>
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <a href="{{ route('voyages.create') }}" class="ct-btn ct-btn-primary">+ {{ __('maritime.voyages.create_title') }}</a>
        @endif
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif

    <div class="ct-m-card">
        <form method="GET" action="{{ route('voyages.index') }}" class="ct-m-filter-bar">
            <input type="text" name="search" class="ct-input" style="flex:1; min-width:220px;"
                   placeholder="{{ __('maritime.voyages.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">

            <select name="vessel_id" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.voyages.vessel') }}</option>
                @foreach ($vessels as $v)
                    <option value="{{ $v->id }}" @selected((string) ($filters['vessel_id'] ?? '') === (string) $v->id)>{{ $v->name }}</option>
                @endforeach
            </select>

            <select name="status" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.common.status') }}</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ __('maritime.voyages.statuses.' . $st) }}</option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-navy">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['vessel_id']))
                <a href="{{ route('voyages.index') }}" class="ct-btn ct-btn-outline">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        <div class="ct-m-table-wrap">
            <table class="ct-m-table">
                <thead>
                    <tr>
                        <th>{{ __('maritime.voyages.voyage_number') }}</th>
                        <th>{{ __('maritime.voyages.vessel') }}</th>
                        <th>{{ __('shipments.columns.route') }}</th>
                        <th>{{ __('maritime.voyages.scheduled_departure') }}</th>
                        <th>{{ __('maritime.voyages.estimated_arrival') }}</th>
                        <th>{{ __('maritime.common.status') }}</th>
                        <th>{{ __('maritime.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($voyages as $voyage)
                        <tr>
                            <td>
                                <a href="{{ route('voyages.show', $voyage) }}">{{ $voyage->voyage_number }}</a>
                                <div style="font-size:11px; color:var(--ct-text-muted);">{{ $voyage->service_lane ?? '-' }} ({{ $voyage->shipments_count }} shipments)</div>
                            </td>
                            <td>{{ $voyage->vessel?->name ?? '-' }}</td>
                            <td>
                                <strong>{{ $voyage->originPort?->city ?? '-' }}</strong> &rarr; <strong>{{ $voyage->destinationPort?->city ?? '-' }}</strong>
                                <div style="font-size:11px; color:var(--ct-text-muted);">{{ $voyage->carrier?->name ?? '-' }}</div>
                            </td>
                            <td>{{ $voyage->scheduled_departure_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>{{ optional($voyage->estimated_arrival_at ?? $voyage->scheduled_arrival_at)->format('d M Y H:i') ?? '-' }}</td>
                            <td>
                                <span class="ct-pill {{ $voyage->status === 'DELAYED' ? 'ct-pill-amber' : ($voyage->status === 'CANCELLED' ? 'ct-pill-red' : '') }}">
                                    {{ __('maritime.voyages.statuses.' . $voyage->status) }}
                                </span>
                            </td>
                            <td><a href="{{ route('voyages.show', $voyage) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="ct-pagination">{{ $voyages->links() }}</div>
    </div>
</div>
@endsection
