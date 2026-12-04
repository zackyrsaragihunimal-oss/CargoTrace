@extends('layouts.app')

@section('title', __('maritime.manifests.title'))
@section('header', __('maritime.manifests.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.brand_subtitle')"
        :title="__('maritime.manifests.title')"
        :subtitle="__('maritime.manifests.subtitle')"
    >
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <x-slot:actions>
                <a href="{{ route('manifests.create') }}" class="ct-btn ct-btn-primary">
                    <x-ui.icon name="plus" />
                    <span>{{ __('maritime.manifests.create_title') }}</span>
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('manifests.index') }}" class="ct-m-filter-bar">
            <div style="flex:1; min-width:220px;">
                <input type="text" name="search" class="ct-input" placeholder="{{ __('maritime.manifests.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">
            </div>

            <select name="customs_status" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.manifests.customs_status') }}</option>
                @foreach ($customsStatuses as $st)
                    <option value="{{ $st }}" @selected(($filters['customs_status'] ?? '') === $st)>{{ __('maritime.manifests.statuses.' . $st) }}</option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['customs_status']))
                <a href="{{ route('manifests.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($manifests->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('maritime.manifests.manifest_number') }}</th>
                            <th>{{ __('maritime.manifests.bill_of_lading_number') }}</th>
                            <th>{{ __('maritime.manifests.shipment') }}</th>
                            <th>{{ __('maritime.manifests.shipper_name') }} / {{ __('maritime.manifests.consignee_name') }}</th>
                            <th>{{ __('maritime.manifests.gross_weight_kg') }}</th>
                            <th>{{ __('maritime.manifests.customs_status') }}</th>
                            <th>{{ __('maritime.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($manifests as $manifest)
                            <tr>
                                <td><a href="{{ route('manifests.show', $manifest) }}">{{ $manifest->manifest_number }}</a></td>
                                <td class="ct-tabular">{{ $manifest->bill_of_lading_number ?? '-' }}</td>
                                <td>
                                    @if ($manifest->shipment)
                                        <a href="{{ route('shipments.show', $manifest->shipment) }}">{{ $manifest->shipment->shipment_number }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $manifest->shipper_name ?? '-' }} &rarr; {{ $manifest->consignee_name ?? '-' }}</td>
                                <td class="ct-tabular">{{ number_format((float) $manifest->gross_weight_kg, 1) }} kg ({{ $manifest->total_packages }} pkg)</td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$manifest->customs_status"
                                        :label="__('maritime.manifests.statuses.' . $manifest->customs_status)"
                                    />
                                </td>
                                <td><a href="{{ route('manifests.show', $manifest) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">{{ $manifests->links() }}</div>
    </section>
</div>
@endsection
