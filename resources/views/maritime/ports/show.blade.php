@extends('layouts.app')

@section('title', $port->name)
@section('header', __('maritime.ports.detail_title'))

@section('content')
@php
    $unlocode = strtoupper((string) ($port->unlocode ?? ''));
    $portMedia = $unlocode !== '' ? config("maritime_media.ports.{$unlocode}") : null;
@endphp

<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="$port->unlocode ?? $port->code ?? $port->location_type"
        :title="$port->name"
        :subtitle="$port->city . ', ' . $port->country . ' (' . ($port->latitude ?? '-') . ', ' . ($port->longitude ?? '-') . ')'"
    >
        <x-slot:actions>
            <a href="{{ route('ports.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('ports.edit', $port) }}" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.edit') }}</a>
                <form method="POST" action="{{ route('ports.destroy', $port) }}" data-confirm-message="{{ __('maritime.common.confirm_delete') }}">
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
            <x-maritime.port-photo :port="$port" variant="showcase" />

            <div>
                <div class="ct-m-card-header" style="margin-bottom:12px;">
                    <h3>{{ $port->name }}</h3>
                    <x-ui.status-badge
                        tone="emerald"
                        :label="$port->port_category ? __('maritime.ports.categories.' . $port->port_category) : ($port->location_type ?? __('maritime.common.active'))"
                    />
                </div>

                <div class="ct-spec-table">
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.ports.unlocode') }} / {{ __('maritime.ports.code') }}</small>
                        <strong class="ct-tabular">{{ $port->unlocode ?? $port->code ?? '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.ports.city') }} / {{ __('maritime.ports.country') }}</small>
                        <strong>{{ $port->city }}, {{ $port->country }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.ports.latitude') }} / {{ __('maritime.ports.longitude') }}</small>
                        <strong class="ct-tabular">{{ $port->latitude ?? '-' }}, {{ $port->longitude ?? '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.ports.port_category') }}</small>
                        <strong>{{ $port->port_category ? __('maritime.ports.categories.' . $port->port_category) : ($port->location_type ?? '-') }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.ports.berth_count') }} &amp; {{ __('maritime.ports.max_draft_meters') }}</small>
                        <strong class="ct-tabular">{{ $port->berth_count ?? '-' }} berth &middot; {{ $port->max_draft_meters ? $port->max_draft_meters . ' m' : '-' }}</strong>
                    </div>
                    <div class="ct-spec-row">
                        <small>{{ __('maritime.ui.photo_source_label') }}</small>
                        <strong>
                            @if ($portMedia)
                                <a href="{{ $portMedia['source_url'] }}" target="_blank" rel="noopener noreferrer">
                                    {{ $portMedia['author'] }} ({{ $portMedia['license'] }})
                                </a>
                            @else
                                {{ __('maritime.ui.photo_unavailable') }}
                            @endif
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="ct-m-card" data-ct-tabs>
        <div class="ct-tabs" role="tablist" aria-label="{{ $port->name }}">
            <button type="button" class="ct-tab-btn is-active" data-ct-tab-btn="info" role="tab" aria-selected="true">
                {{ __('maritime.ui.tab_port_info') }}
            </button>
            <button type="button" class="ct-tab-btn" data-ct-tab-btn="schedule" role="tab" aria-selected="false">
                {{ __('maritime.ui.tab_port_schedule') }} ({{ $port->originVoyages->count() + $port->destinationVoyages->count() }})
            </button>
            <button type="button" class="ct-tab-btn" data-ct-tab-btn="weather" role="tab" aria-selected="false">
                {{ __('maritime.ui.tab_port_weather') }}
            </button>
        </div>

        <div data-ct-tab-panel="info">
            <x-maritime.weather-card :weather="$weather" :title="__('maritime.ports.weather_title')" />
        </div>

        <div data-ct-tab-panel="schedule" hidden>
            <div class="ct-m-grid-2">
                <div>
                    <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.origin_port') }}</h3></div>
                    @if ($port->originVoyages->isEmpty())
                        <x-ui.empty-state :title="__('maritime.common.empty')" />
                    @else
                        <div class="ct-m-table-wrap">
                            <table class="ct-m-table" style="min-width:440px;">
                                <thead>
                                    <tr>
                                        <th>{{ __('maritime.voyages.voyage_number') }}</th>
                                        <th>{{ __('maritime.voyages.vessel') }}</th>
                                        <th>{{ __('maritime.voyages.destination_port') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($port->originVoyages as $v)
                                        <tr>
                                            <td><a href="{{ route('voyages.show', $v) }}">{{ $v->voyage_number }}</a></td>
                                            <td>{{ $v->vessel?->name ?? '-' }}</td>
                                            <td>{{ $v->destinationPort?->city ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div>
                    <div class="ct-m-card-header"><h3>{{ __('maritime.voyages.destination_port') }}</h3></div>
                    @if ($port->destinationVoyages->isEmpty())
                        <x-ui.empty-state :title="__('maritime.common.empty')" />
                    @else
                        <div class="ct-m-table-wrap">
                            <table class="ct-m-table" style="min-width:440px;">
                                <thead>
                                    <tr>
                                        <th>{{ __('maritime.voyages.voyage_number') }}</th>
                                        <th>{{ __('maritime.voyages.vessel') }}</th>
                                        <th>{{ __('maritime.voyages.origin_port') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($port->destinationVoyages as $v)
                                        <tr>
                                            <td><a href="{{ route('voyages.show', $v) }}">{{ $v->voyage_number }}</a></td>
                                            <td>{{ $v->vessel?->name ?? '-' }}</td>
                                            <td>{{ $v->originPort?->city ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div data-ct-tab-panel="weather" hidden>
            <div class="ct-m-card-header">
                <h3>{{ __('maritime.ports.weather_title') }}</h3>
                <span>{{ $weather['observed_at'] ?? '-' }}</span>
            </div>

            <div class="ct-spec-table">
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ports.name') }}</small>
                    <strong>{{ $port->name }}</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ports.wind_direction') }}</small>
                    <strong class="ct-tabular">{{ $weather['wind_direction_deg'] ?? '-' }}&deg;</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ports.wave_height') }}</small>
                    <strong class="ct-tabular">{{ isset($weather['wave_height_m']) && $weather['wave_height_m'] !== null ? $weather['wave_height_m'] . ' m' : '-' }}</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ports.humidity') }}</small>
                    <strong class="ct-tabular">{{ isset($weather['humidity_pct']) && $weather['humidity_pct'] !== null ? $weather['humidity_pct'] . '%' : '-' }}</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ports.precipitation') }}</small>
                    <strong class="ct-tabular">{{ isset($weather['precipitation_mm']) && $weather['precipitation_mm'] !== null ? $weather['precipitation_mm'] . ' mm' : '-' }}</strong>
                </div>
                <div class="ct-spec-row">
                    <small>{{ __('maritime.ports.timezone') }}</small>
                    <strong>{{ $port->timezone ?? 'Asia/Jakarta' }}</strong>
                </div>
            </div>
        </div>
    </section>

    <x-maritime.news-live-feed
        :news="$portNews['items'] ?? collect()"
        :feed-health="$portNews['feed_health'] ?? null"
        :port-id="$port->id"
        :can-sync="false"
        :compact="true"
        :compact-empty="true"
        :max-items="6"
    />
</div>
@endsection
