@extends('layouts.app')

@section('title', __('maritime.vessels.title'))
@section('header', __('maritime.vessels.title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.brand_subtitle') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.vessels.title') }}</h1>
            <p class="ct-m-subtitle">{{ __('maritime.vessels.subtitle') }}</p>
        </div>
        @if (auth()->user()->isAdmin())
            <div class="ct-m-actions">
                <a href="{{ route('vessels.create') }}" class="ct-btn ct-btn-primary">+ {{ __('maritime.vessels.create_title') }}</a>
            </div>
        @endif
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif

    <div class="ct-m-card">
        <form method="GET" action="{{ route('vessels.index') }}" class="ct-m-filter-bar">
            <input type="text" name="search" class="ct-input" style="flex:1; min-width:220px;"
                   placeholder="{{ __('maritime.vessels.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">

            <select name="vessel_type" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.vessels.vessel_type') }}</option>
                @foreach ($vesselTypes as $type)
                    <option value="{{ $type }}" @selected(($filters['vessel_type'] ?? '') === $type)>
                        {{ __('maritime.vessels.types.' . $type) }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.common.status') }}</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>
                        {{ __('maritime.vessels.statuses.' . $st) }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-navy">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['vessel_type']) || !empty($filters['status']) || !empty($filters['carrier_id']))
                <a href="{{ route('vessels.index') }}" class="ct-btn ct-btn-outline">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        <div class="ct-m-table-wrap">
            <table class="ct-m-table">
                <thead>
                    <tr>
                        <th>{{ __('maritime.vessels.name') }}</th>
                        <th>{{ __('maritime.vessels.imo_number') }}</th>
                        <th>{{ __('maritime.vessels.vessel_type') }}</th>
                        <th>{{ __('maritime.vessels.carrier') }}</th>
                        <th>{{ __('maritime.vessels.capacity_teu') }}</th>
                        <th>{{ __('maritime.ais.feed_status') }}</th>
                        <th>{{ __('maritime.common.status') }}</th>
                        <th>{{ __('maritime.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vessels as $vessel)
                        <tr>
                            <td>
                                <a href="{{ route('vessels.show', $vessel) }}">{{ $vessel->name }}</a>
                                <div style="font-size:11px; color:var(--ct-text-muted);">{{ $vessel->flag_country ?? '-' }} ({{ $vessel->call_sign ?? '-' }})</div>
                            </td>
                            <td>
                                <strong>{{ $vessel->imo_number }}</strong>
                                <div style="font-size:11px; color:var(--ct-text-muted);">MMSI: {{ $vessel->mmsi ?? '-' }}</div>
                            </td>
                            <td>{{ __('maritime.vessels.types.' . $vessel->vessel_type) }}</td>
                            <td>{{ $vessel->carrier?->name ?? '-' }}</td>
                            <td>{{ $vessel->capacity_teu ? number_format($vessel->capacity_teu) . ' TEU' : '-' }}</td>
                            <td>
                                @php $aisFeed = $vessel->latestPosition?->feed_status ?? 'UNAVAILABLE'; @endphp
                                <span class="ct-pill {{ $aisFeed === 'LIVE' ? '' : ($aisFeed === 'DELAYED' ? 'ct-pill-amber' : 'ct-pill-slate') }}">
                                    {{ __('maritime.ais.statuses.' . $aisFeed) }}
                                </span>
                            </td>
                            <td>
                                <span class="ct-pill ct-pill-navy">{{ __('maritime.vessels.statuses.' . $vessel->operational_status) }}</span>
                            </td>
                            <td>
                                <a href="{{ route('vessels.show', $vessel) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="ct-m-empty">{{ __('maritime.common.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ct-pagination">{{ $vessels->links() }}</div>
    </div>
</div>
@endsection
