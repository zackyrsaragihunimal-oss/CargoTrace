@extends('layouts.app')

@section('title', __('maritime.vessels.title'))
@section('header', __('maritime.vessels.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.brand_subtitle')"
        :title="__('maritime.vessels.title')"
        :subtitle="__('maritime.vessels.subtitle')"
    >
        @if (auth()->user()->isAdmin())
            <x-slot:actions>
                <a href="{{ route('vessels.create') }}" class="ct-btn ct-btn-primary">
                    <x-ui.icon name="plus" />
                    <span>{{ __('maritime.vessels.create_title') }}</span>
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <x-maritime.global-ais-map
        :config="$globalAisConfig ?? []"
        :demo-markers="$demoFleetMapMarkers ?? []"
    />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('vessels.index') }}" class="ct-m-filter-bar">
            <div style="flex:1; min-width:220px;">
                <input type="text" name="search" class="ct-input" placeholder="{{ __('maritime.vessels.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">
            </div>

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

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['vessel_type']) || !empty($filters['status']) || !empty($filters['carrier_id']))
                <a href="{{ route('vessels.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($vessels->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" />
        @else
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
                        @foreach ($vessels as $vessel)
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <x-maritime.vessel-visual :vessel="$vessel" variant="thumb" />
                                        <div>
                                            <a href="{{ route('vessels.show', $vessel) }}">{{ $vessel->name }}</a>
                                            <span class="ct-subcell">{{ $vessel->flag_country ?? '-' }} ({{ $vessel->call_sign ?? '-' }})</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong>{{ $vessel->imo_number }}</strong>
                                    <span class="ct-subcell">MMSI: {{ $vessel->mmsi ?? '-' }}</span>
                                </td>
                                <td>{{ __('maritime.vessels.types.' . $vessel->vessel_type) }}</td>
                                <td>{{ $vessel->carrier?->name ?? '-' }}</td>
                                <td class="ct-tabular">{{ $vessel->capacity_teu ? number_format($vessel->capacity_teu) . ' TEU' : '-' }}</td>
                                <td>
                                    @php
                                        $aisPos = ($aisDriver ?? 'mock') === 'mock' ? $vessel->latestPosition : $vessel->latestRealPosition;
                                        $aisFeed = $aisPos
                                            ? ($aisPos->is_mock ? 'MOCK' : app(\App\Services\AisService::class)->classifyDisplayStatus($aisPos->observed_at, false, true))
                                            : (($aisDriver ?? 'mock') === 'openwaters' ? 'NO_COVERAGE' : 'UNAVAILABLE');
                                    @endphp
                                    <x-ui.status-badge
                                        :status="$aisFeed"
                                        :label="__('maritime.ais.statuses.' . $aisFeed)"
                                        :pulse="!($aisPos?->is_mock) && $aisFeed === 'LIVE'"
                                    />
                                </td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$vessel->operational_status"
                                        :label="__('maritime.vessels.statuses.' . $vessel->operational_status)"
                                    />
                                </td>
                                <td>
                                    <a href="{{ route('vessels.show', $vessel) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">{{ $vessels->links() }}</div>
    </section>

    <x-maritime.ais-corridor-monitor
        :ais-overview="$aisOverview ?? null"
        :corridor-vessels="$corridorVessels ?? []"
        :can-sync="auth()->user()->isAdmin() || auth()->user()->isOperator()"
    />
</div>
@endsection
