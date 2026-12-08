@extends('layouts.app')

@section('title', $vessel->name)
@section('header', __('maritime.vessels.detail_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="$vessel->imo_number . ' · ' . __('maritime.vessels.types.' . $vessel->vessel_type)"
        :title="$vessel->name"
        :subtitle="($vessel->carrier?->name ?? '-') . ' · ' . ($vessel->flag_country ?? '-')"
    >
        <x-slot:actions>
            <a href="{{ route('vessels.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('vessels.edit', $vessel) }}" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.edit') }}</a>
                <form method="POST" action="{{ route('vessels.destroy', $vessel) }}" data-confirm-message="{{ __('maritime.common.confirm_delete') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ct-btn ct-btn-danger ct-btn-sm">{{ __('maritime.common.delete') }}</button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <div class="ct-showcase-split">
            <x-maritime.vessel-visual :vessel="$vessel" variant="showcase" />

            <div>
                <div class="ct-m-card-header" style="margin-bottom:12px;">
                    <h3>{{ $vessel->name }}</h3>
                    <x-ui.status-badge
                        :status="$vessel->operational_status"
                        :label="__('maritime.vessels.statuses.' . $vessel->operational_status)"
                    />
                </div>

                <div class="ct-spec-table">
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.imo_number') }}</small>
                        <strong class="ct-tabular">{{ $vessel->imo_number }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.mmsi') }}</small>
                        <strong class="ct-tabular">{{ $vessel->mmsi ?? '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.vessel_type') }}</small>
                        <strong>{{ __('maritime.vessels.types.' . $vessel->vessel_type) }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.call_sign') }}</small>
                        <strong class="ct-tabular">{{ $vessel->call_sign ?? '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.capacity_teu') }}</small>
                        <strong class="ct-tabular">{{ $vessel->capacity_teu ? number_format($vessel->capacity_teu) . ' TEU' : '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.deadweight_tonnage') }}</small>
                        <strong class="ct-tabular">{{ $vessel->deadweight_tonnage ? number_format((float) $vessel->deadweight_tonnage) . ' DWT' : '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.carrier') }}</small>
                        <strong>{{ $vessel->carrier?->name ?? '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.vessels.flag_country') }}</small>
                        <strong>{{ $vessel->flag_country ?? '-' }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="ct-m-kpi-grid ct-kpi-cols-4">
        <x-ui.kpi-card
            :label="__('maritime.vessels.capacity_teu')"
            :value="$vessel->capacity_teu ? number_format($vessel->capacity_teu) : '-'"
            icon="container"
            tone="navy"
        />
        <x-ui.kpi-card
            :label="__('maritime.vessels.deadweight_tonnage')"
            :value="$vessel->deadweight_tonnage ? number_format((float) $vessel->deadweight_tonnage) : '-'"
            icon="vessel"
            tone="sky"
        />
        <x-ui.kpi-card
            :label="__('maritime.vessels.service_speed_knots')"
            :value="$vessel->service_speed_knots ? $vessel->service_speed_knots . ' kn' : '-'"
            icon="voyage"
            tone="emerald"
        />
        <x-ui.kpi-card
            :label="__('maritime.vessels.operational_status')"
            :value="__('maritime.vessels.statuses.' . $vessel->operational_status)"
            icon="anchor"
            tone="navy"
        />
    </section>

    <section class="ct-m-card" data-ct-tabs>
        <div class="ct-tabs" role="tablist" aria-label="{{ $vessel->name }}">
            <button type="button" class="ct-tab-btn is-active" data-ct-tab-btn="general" role="tab" aria-selected="true">
                {{ __('maritime.ui.tab_general') }}
            </button>
            <button type="button" class="ct-tab-btn" data-ct-tab-btn="voyages" role="tab" aria-selected="false">
                {{ __('maritime.ui.tab_voyages') }} ({{ $vessel->voyages->count() }})
            </button>
            <button type="button" class="ct-tab-btn" data-ct-tab-btn="ais" role="tab" aria-selected="false">
                {{ __('maritime.ui.tab_ais_history') }}
            </button>
        </div>

        <div data-ct-tab-panel="general">
            <x-maritime.ais-card
                :vessel="$vessel"
                :ais-status="$aisStatus"
                :can-refresh="auth()->user()->isAdmin() || auth()->user()->isOperator()"
            />

            @if ($vessel->notes)
                <div class="ct-m-notice" style="margin-top:12px;">
                    <strong>{{ __('maritime.vessels.notes') }}:</strong> {{ $vessel->notes }}
                </div>
            @endif
        </div>

        <div data-ct-tab-panel="voyages" hidden>
            <div class="ct-m-card-header">
                <h3>{{ __('maritime.vessels.active_voyages') }}</h3>
            </div>

            @if ($vessel->voyages->isEmpty())
                <x-ui.empty-state :title="__('maritime.common.empty')" />
            @else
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
                            @foreach ($vessel->voyages as $voyage)
                                <tr>
                                    <td><a href="{{ route('voyages.show', $voyage) }}">{{ $voyage->voyage_number }}</a></td>
                                    <td>{{ $voyage->service_lane ?? '-' }}</td>
                                    <td>{{ $voyage->originPort?->city ?? '-' }}</td>
                                    <td>{{ $voyage->destinationPort?->city ?? '-' }}</td>
                                    <td class="ct-tabular">{{ $voyage->scheduled_departure_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td>
                                        <x-ui.status-badge
                                            :status="$voyage->status"
                                            :label="__('maritime.voyages.statuses.' . $voyage->status)"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div data-ct-tab-panel="ais" hidden>
            @php
                $tabIsMock = !empty($aisStatus['is_mock']);
                $tabFeedStatus = $tabIsMock ? 'MOCK' : ($aisStatus['feed_status'] ?? 'UNAVAILABLE');
            @endphp
            <div class="ct-m-card-header">
                <h3>{{ __('maritime.ais.title') }}</h3>
                <x-ui.status-badge
                    :status="$tabFeedStatus"
                    :label="__('maritime.ais.statuses.' . $tabFeedStatus)"
                    :pulse="!$tabIsMock && $tabFeedStatus === 'LIVE'"
                />
            </div>
            <div class="ct-spec-table">
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ais.feed_status') }}</small>
                    <strong>{{ __('maritime.ais.statuses.' . $tabFeedStatus) }}</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ais.provider') }}</small>
                    <strong>
                        {{ $aisStatus['source_provider'] ?? '-' }}
                        @if (!empty($aisStatus['upstream_source']))
                            ({{ $aisStatus['upstream_source'] }})
                        @endif
                    </strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ais.coordinates') }}</small>
                    <strong class="ct-tabular">
                        {{ isset($aisStatus['latitude'], $aisStatus['longitude']) ? $aisStatus['latitude'] . ', ' . $aisStatus['longitude'] : '-' }}
                    </strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ais.speed_course') }}</small>
                    <strong class="ct-tabular">
                        {{ $aisStatus['speed_knots'] ?? '-' }} kn / {{ $aisStatus['course_deg'] ?? '-' }}&deg;
                        @if (isset($aisStatus['heading_deg']) && $aisStatus['heading_deg'] !== null)
                            &middot; HDG {{ $aisStatus['heading_deg'] }}&deg;
                        @endif
                    </strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ais.nav_status') }}</small>
                    <strong>{{ $aisStatus['nav_status'] ?? __('maritime.vessels.statuses.' . $vessel->operational_status) }}</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ais.observed_at') }}</small>
                    <strong class="ct-tabular">{{ $aisStatus['observed_at_human'] ?? $aisStatus['observed_at'] ?? '-' }}</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ais.fetched_at') }}</small>
                    <strong class="ct-tabular">{{ $aisStatus['fetched_at_human'] ?? $aisStatus['fetched_at'] ?? '-' }}</strong>
                </div>
                @if (!empty($aisStatus['attribution']))
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.ais.attribution') }}</small>
                        <strong>{{ $aisStatus['attribution'] }}</strong>
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
