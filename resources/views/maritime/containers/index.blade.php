@extends('layouts.app')

@section('title', __('maritime.containers.title'))
@section('header', __('maritime.containers.title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.brand_subtitle') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.containers.title') }}</h1>
            <p class="ct-m-subtitle">{{ __('maritime.containers.subtitle') }}</p>
        </div>
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <a href="{{ route('containers.create') }}" class="ct-btn ct-btn-primary">+ {{ __('maritime.containers.create_title') }}</a>
        @endif
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif

    <div class="ct-m-card">
        <form method="GET" action="{{ route('containers.index') }}" class="ct-m-filter-bar">
            <input type="text" name="search" class="ct-input" style="flex:1; min-width:220px;"
                   placeholder="{{ __('maritime.containers.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">

            <select name="size_type" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.containers.size_type') }}</option>
                @foreach ($sizeTypes as $st)
                    <option value="{{ $st }}" @selected(($filters['size_type'] ?? '') === $st)>{{ $st }}</option>
                @endforeach
            </select>

            <select name="status" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.common.status') }}</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ __('maritime.containers.statuses.' . $st) }}</option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-navy">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['size_type']) || !empty($filters['status']))
                <a href="{{ route('containers.index') }}" class="ct-btn ct-btn-outline">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        <div class="ct-m-table-wrap">
            <table class="ct-m-table">
                <thead>
                    <tr>
                        <th>{{ __('maritime.containers.container_number') }}</th>
                        <th>{{ __('maritime.containers.size_type') }}</th>
                        <th>{{ __('maritime.containers.seal_number') }}</th>
                        <th>{{ __('maritime.containers.shipment') }}</th>
                        <th>{{ __('maritime.containers.cargo_weight_kg') }}</th>
                        <th>{{ __('maritime.common.status') }}</th>
                        <th>{{ __('maritime.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($containers as $container)
                        <tr>
                            <td>
                                <a href="{{ route('containers.show', $container) }}">{{ $container->container_number }}</a>
                                @if ($container->is_reefer)
                                    <span class="ct-pill ct-pill-navy">Reefer {{ $container->temperature_c !== null ? $container->temperature_c . '°C' : '' }}</span>
                                @endif
                                @if ($container->is_hazmat)
                                    <span class="ct-pill ct-pill-red">Hazmat</span>
                                @endif
                            </td>
                            <td><span class="ct-pill ct-pill-slate">{{ $container->size_type }}</span></td>
                            <td>{{ $container->seal_number ?? '-' }}</td>
                            <td>
                                @if ($container->shipment)
                                    <a href="{{ route('shipments.show', $container->shipment) }}">{{ $container->shipment->shipment_number }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $container->cargo_weight_kg ? number_format((float) $container->cargo_weight_kg, 1) . ' kg' : '-' }}</td>
                            <td><span class="ct-pill">{{ __('maritime.containers.statuses.' . $container->status) }}</span></td>
                            <td><a href="{{ route('containers.show', $container) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="ct-pagination">{{ $containers->links() }}</div>
    </div>
</div>
@endsection
