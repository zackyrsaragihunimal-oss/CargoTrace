@extends('layouts.app')

@section('title', __('maritime.voyages.title'))
@section('header', __('maritime.voyages.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.brand_subtitle')"
        :title="__('maritime.voyages.title')"
        :subtitle="__('maritime.voyages.subtitle')"
    >
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <x-slot:actions>
                <a href="{{ route('voyages.create') }}" class="ct-btn ct-btn-primary">
                    <x-ui.icon name="plus" />
                    <span>{{ __('maritime.voyages.create_title') }}</span>
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('voyages.index') }}" class="ct-m-filter-bar">
            <div style="flex:1; min-width:220px;">
                <input type="text" name="search" class="ct-input" placeholder="{{ __('maritime.voyages.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">
            </div>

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

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['vessel_id']))
                <a href="{{ route('voyages.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($voyages->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" />
        @else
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
                        @foreach ($voyages as $voyage)
                            <tr>
                                <td>
                                    <a href="{{ route('voyages.show', $voyage) }}">{{ $voyage->voyage_number }}</a>
                                    <span class="ct-subcell">{{ $voyage->service_lane ?? '-' }} ({{ $voyage->shipments_count }} {{ __('app.shipments') }})</span>
                                </td>
                                <td>{{ $voyage->vessel?->name ?? '-' }}</td>
                                <td>
                                    <strong>{{ $voyage->originPort?->city ?? '-' }} &rarr; {{ $voyage->destinationPort?->city ?? '-' }}</strong>
                                    <span class="ct-subcell">{{ $voyage->carrier?->name ?? '-' }}</span>
                                </td>
                                <td class="ct-tabular">{{ $voyage->scheduled_departure_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="ct-tabular">{{ optional($voyage->estimated_arrival_at ?? $voyage->scheduled_arrival_at)->format('d M Y H:i') ?? '-' }}</td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$voyage->status"
                                        :label="__('maritime.voyages.statuses.' . $voyage->status)"
                                    />
                                </td>
                                <td><a href="{{ route('voyages.show', $voyage) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">{{ $voyages->links() }}</div>
    </section>
</div>
@endsection
