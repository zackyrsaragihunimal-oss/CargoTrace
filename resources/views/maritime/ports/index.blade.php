@extends('layouts.app')

@section('title', __('maritime.ports.title'))
@section('header', __('maritime.ports.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.brand_subtitle')"
        :title="__('maritime.ports.title')"
        :subtitle="__('maritime.ports.subtitle')"
    >
        @if (auth()->user()->isAdmin())
            <x-slot:actions>
                <a href="{{ route('ports.create') }}" class="ct-btn ct-btn-primary">
                    <x-ui.icon name="plus" />
                    <span>{{ __('maritime.ports.create_title') }}</span>
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('ports.index') }}" class="ct-m-filter-bar">
            <div style="flex:1; min-width:220px;">
                <input type="text" name="search" class="ct-input" placeholder="{{ __('maritime.ports.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">
            </div>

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

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['country']) || !empty($filters['port_category']))
                <a href="{{ route('ports.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($ports->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" />
        @else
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
                        @foreach ($ports as $port)
                            <tr>
                                <td>
                                    <strong>{{ $port->unlocode ?? ($port->code ?? '-') }}</strong>
                                    @if ($port->code && $port->unlocode && $port->code !== $port->unlocode)
                                        <span class="ct-subcell">{{ $port->code }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <x-maritime.port-photo :port="$port" variant="thumb" />
                                        <div>
                                            <a href="{{ route('ports.show', $port) }}">{{ $port->name }}</a>
                                            <span class="ct-subcell ct-tabular">{{ $port->latitude }}, {{ $port->longitude }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $port->city }}, {{ $port->country }}</td>
                                <td>
                                    @if ($port->port_category)
                                        <x-ui.status-badge tone="emerald" :label="__('maritime.ports.categories.' . $port->port_category)" />
                                    @else
                                        <x-ui.status-badge tone="slate" :label="$port->location_type" />
                                    @endif
                                </td>
                                <td class="ct-tabular">{{ $port->max_draft_meters ? $port->max_draft_meters . ' m' : '-' }}</td>
                                <td>
                                    <a href="{{ route('ports.show', $port) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">{{ $ports->links() }}</div>
    </section>
</div>
@endsection
