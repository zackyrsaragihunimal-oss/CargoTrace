@extends('layouts.app')

@section('title', __('maritime.manifests.title'))
@section('header', __('maritime.manifests.title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.brand_subtitle') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.manifests.title') }}</h1>
            <p class="ct-m-subtitle">{{ __('maritime.manifests.subtitle') }}</p>
        </div>
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <a href="{{ route('manifests.create') }}" class="ct-btn ct-btn-primary">+ {{ __('maritime.manifests.create_title') }}</a>
        @endif
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif

    <div class="ct-m-card">
        <form method="GET" action="{{ route('manifests.index') }}" class="ct-m-filter-bar">
            <input type="text" name="search" class="ct-input" style="flex:1; min-width:220px;"
                   placeholder="{{ __('maritime.manifests.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">

            <select name="customs_status" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.manifests.customs_status') }}</option>
                @foreach ($customsStatuses as $st)
                    <option value="{{ $st }}" @selected(($filters['customs_status'] ?? '') === $st)>{{ __('maritime.manifests.statuses.' . $st) }}</option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-navy">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['customs_status']))
                <a href="{{ route('manifests.index') }}" class="ct-btn ct-btn-outline">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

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
                    @forelse ($manifests as $manifest)
                        <tr>
                            <td><a href="{{ route('manifests.show', $manifest) }}">{{ $manifest->manifest_number }}</a></td>
                            <td>{{ $manifest->bill_of_lading_number ?? '-' }}</td>
                            <td>
                                @if ($manifest->shipment)
                                    <a href="{{ route('shipments.show', $manifest->shipment) }}">{{ $manifest->shipment->shipment_number }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $manifest->shipper_name ?? '-' }} &rarr; {{ $manifest->consignee_name ?? '-' }}</td>
                            <td>{{ number_format((float) $manifest->gross_weight_kg, 1) }} kg ({{ $manifest->total_packages }} pkg)</td>
                            <td>
                                <span class="ct-pill {{ $manifest->customs_status === 'HOLD' ? 'ct-pill-red' : ($manifest->customs_status === 'CLEARED' ? '' : 'ct-pill-amber') }}">
                                    {{ __('maritime.manifests.statuses.' . $manifest->customs_status) }}
                                </span>
                            </td>
                            <td><a href="{{ route('manifests.show', $manifest) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.view') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="ct-pagination">{{ $manifests->links() }}</div>
    </div>
</div>
@endsection
