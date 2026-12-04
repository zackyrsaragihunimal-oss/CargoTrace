@extends('layouts.app')

@section('title', $container->container_number)
@section('header', __('maritime.containers.detail_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ $container->size_type }} &middot; {{ __('maritime.containers.statuses.' . $container->status) }}</span>
            <h1 class="ct-m-title">{{ $container->container_number }}</h1>
        </div>
        <div class="ct-m-actions">
            <a href="{{ route('containers.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('containers.edit', $container) }}" class="ct-btn ct-btn-navy">{{ __('maritime.common.edit') }}</a>
            @endif
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('containers.destroy', $container) }}" onsubmit="return confirm('{{ __('maritime.common.confirm_delete') }}');">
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

    <div class="ct-m-card">
        <div class="ct-m-grid-3">
            <div><strong>{{ __('maritime.containers.seal_number') }}:</strong><br>{{ $container->seal_number ?? '-' }}</div>
            <div><strong>{{ __('maritime.containers.shipment') }}:</strong><br>
                @if ($container->shipment)
                    <a href="{{ route('shipments.show', $container->shipment) }}">{{ $container->shipment->shipment_number }}</a>
                @else
                    -
                @endif
            </div>
            <div><strong>{{ __('maritime.containers.voyage') }}:</strong><br>{{ $container->voyage?->voyage_number ?? '-' }}</div>
            <div><strong>{{ __('maritime.containers.cargo_weight_kg') }}:</strong><br>{{ $container->cargo_weight_kg ? number_format((float) $container->cargo_weight_kg, 1) . ' kg' : '-' }}</div>
            <div><strong>{{ __('maritime.containers.volume_cbm') }}:</strong><br>{{ $container->volume_cbm ?? '-' }} m&sup3;</div>
            <div><strong>{{ __('maritime.containers.temperature_c') }}:</strong><br>{{ $container->temperature_c !== null ? $container->temperature_c . ' °C' : '-' }}</div>
        </div>
    </div>
</div>
@endsection
