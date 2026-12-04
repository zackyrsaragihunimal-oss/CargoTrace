@extends('layouts.app')

@section('title', $container->container_number)
@section('header', __('maritime.containers.detail_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="$container->size_type . ' · ' . __('maritime.containers.statuses.' . $container->status)"
        :title="$container->container_number"
    >
        <x-slot:actions>
            <a href="{{ route('containers.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('containers.edit', $container) }}" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.edit') }}</a>
            @endif
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('containers.destroy', $container) }}" data-confirm-message="{{ __('maritime.common.confirm_delete') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ct-btn ct-btn-danger ct-btn-sm">{{ __('maritime.common.delete') }}</button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <div class="ct-m-grid-3">
            <div class="ct-info-tile">
                <small>{{ __('maritime.containers.seal_number') }}</small>
                <strong class="ct-tabular">{{ $container->seal_number ?? '-' }}</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.containers.shipment') }}</small>
                <strong>
                    @if ($container->shipment)
                        <a href="{{ route('shipments.show', $container->shipment) }}">{{ $container->shipment->shipment_number }}</a>
                    @else
                        -
                    @endif
                </strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.containers.voyage') }}</small>
                <strong>{{ $container->voyage?->voyage_number ?? '-' }}</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.containers.cargo_weight_kg') }}</small>
                <strong class="ct-tabular">{{ $container->cargo_weight_kg ? number_format((float) $container->cargo_weight_kg, 1) . ' kg' : '-' }}</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.containers.volume_cbm') }}</small>
                <strong class="ct-tabular">{{ $container->volume_cbm ?? '-' }} m&sup3;</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.containers.temperature_c') }}</small>
                <strong class="ct-tabular">{{ $container->temperature_c !== null ? $container->temperature_c . ' °C' : '-' }}</strong>
            </div>
        </div>
    </section>
</div>
@endsection
