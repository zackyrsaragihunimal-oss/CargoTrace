@extends('layouts.app')

@section('title', __('maritime.containers.title'))
@section('header', __('maritime.containers.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.brand_subtitle')"
        :title="__('maritime.containers.title')"
        :subtitle="__('maritime.containers.subtitle')"
    >
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <x-slot:actions>
                <a href="{{ route('containers.create') }}" class="ct-btn ct-btn-primary">
                    <x-ui.icon name="plus" />
                    <span>{{ __('maritime.containers.create_title') }}</span>
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('containers.index') }}" class="ct-m-filter-bar">
            <div style="flex:1; min-width:220px;">
                <input type="text" name="search" class="ct-input" placeholder="{{ __('maritime.containers.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">
            </div>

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

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['size_type']) || !empty($filters['status']))
                <a href="{{ route('containers.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($containers->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" />
        @else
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
                        @foreach ($containers as $container)
                            <tr>
                                <td>
                                    <a href="{{ route('containers.show', $container) }}">{{ $container->container_number }}</a>
                                    <div style="display:flex; gap:5px; margin-top:4px;">
                                        @if ($container->is_reefer)
                                            <x-ui.status-badge tone="navy" :label="'Reefer ' . ($container->temperature_c !== null ? $container->temperature_c . '°C' : '')" />
                                        @endif
                                        @if ($container->is_hazmat)
                                            <x-ui.status-badge tone="red" label="Hazmat" />
                                        @endif
                                    </div>
                                </td>
                                <td><x-ui.status-badge tone="slate" :label="$container->size_type" /></td>
                                <td class="ct-tabular">{{ $container->seal_number ?? '-' }}</td>
                                <td>
                                    @if ($container->shipment)
                                        <a href="{{ route('shipments.show', $container->shipment) }}">{{ $container->shipment->shipment_number }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="ct-tabular">{{ $container->cargo_weight_kg ? number_format((float) $container->cargo_weight_kg, 1) . ' kg' : '-' }}</td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$container->status"
                                        :label="__('maritime.containers.statuses.' . $container->status)"
                                    />
                                </td>
                                <td><a href="{{ route('containers.show', $container) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">{{ $containers->links() }}</div>
    </section>
</div>
@endsection
