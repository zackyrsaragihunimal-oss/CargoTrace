@extends('layouts.app')

@section('title', __('maritime.ports.title'))
@section('header', __('maritime.ports.title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.brand_subtitle') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.ports.title') }}</h1>
            <p class="ct-m-subtitle">{{ __('maritime.ports.subtitle') }}</p>
        </div>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('ports.create') }}" class="ct-btn ct-btn-primary">+ {{ __('maritime.ports.create_title') }}</a>
        @endif
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif

    <div class="ct-m-card">
        <form method="GET" action="{{ route('ports.index') }}" class="ct-m-filter-bar">
            <input type="text" name="search" class="ct-input" style="flex:1; min-width:220px;"
                   placeholder="{{ __('maritime.ports.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">

            <select name="country" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.ports.country') }}</option>
                @foreach ($countries as $country)
                    <option value="{{ $country }}" @selected(($filters['country'] ?? '') === $country)>{{ $country }}</option>
                @endforeach
            </select>

            <select name="port_category" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.ports.port_category') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected(($filters['port_category'] ?? '') === $cat)>
                        {{ __('maritime.ports.categories.' . $cat) }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-navy">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['country']) || !empty($filters['port_category']))
                <a href="{{ route('ports.index') }}" class="ct-btn ct-btn-outline">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        <div class="ct-m-table-wrap">
            <table class="ct-m-table">
                <thead>
                    <tr>
                        <th>{{ __('maritime.ports.unlocode') }}</th>
                        <th>{{ __('maritime.ports.name') }}</th>
                        <th>{{ __('maritime.ports.city') }} / {{ __('maritime.ports.country') }}</th>
                        <th>{{ __('maritime.ports.port_category') }}</th>
                        <th>{{ __('maritime.ports.max_draft_meters') }}</th>
                        <th>{{ __('maritime.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ports as $port)
                        <tr>
                            <td>
                                <strong>{{ $port->unlocode ?? ($port->code ?? '-') }}</strong>
                                @if ($port->code && $port->unlocode && $port->code !== $port->unlocode)
                                    <div style="font-size:11px; color:var(--ct-text-muted);">{{ $port->code }}</div>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('ports.show', $port) }}">{{ $port->name }}</a>
                                <div style="font-size:11px; color:var(--ct-text-muted);">{{ $port->latitude }}, {{ $port->longitude }}</div>
                            </td>
                            <td>{{ $port->city }}, {{ $port->country }}</td>
                            <td>
                                @if ($port->port_category)
                                    <span class="ct-pill">{{ __('maritime.ports.categories.' . $port->port_category) }}</span>
                                @else
                                    <span class="ct-pill ct-pill-slate">{{ $port->location_type }}</span>
                                @endif
                            </td>
                            <td>{{ $port->max_draft_meters ? $port->max_draft_meters . ' m' : '-' }}</td>
                            <td>
                                <a href="{{ route('ports.show', $port) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ct-pagination">{{ $ports->links() }}</div>
    </div>
</div>
@endsection
