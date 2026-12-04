@extends('layouts.app')

@section('title', $manifest->manifest_number)
@section('header', __('maritime.manifests.detail_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="'B/L ' . ($manifest->bill_of_lading_number ?? '-') . ' · ' . __('maritime.manifests.statuses.' . $manifest->customs_status)"
        :title="$manifest->manifest_number"
    >
        <x-slot:actions>
            <a href="{{ route('manifests.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('manifests.edit', $manifest) }}" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.edit') }}</a>
            @endif
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('manifests.destroy', $manifest) }}" data-confirm-message="{{ __('maritime.common.confirm_delete') }}">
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
                <small>{{ __('maritime.manifests.shipment') }}</small>
                <strong>
                    <a href="{{ route('shipments.show', $manifest->shipment) }}">{{ $manifest->shipment->shipment_number }}</a>
                </strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.manifests.shipper_name') }}</small>
                <strong>{{ $manifest->shipper_name ?? '-' }}</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.manifests.consignee_name') }}</small>
                <strong>{{ $manifest->consignee_name ?? '-' }}</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.manifests.notify_party') }}</small>
                <strong>{{ $manifest->notify_party ?? '-' }}</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.manifests.total_packages') }}</small>
                <strong class="ct-tabular">{{ number_format($manifest->total_packages) }}</strong>
            </div>
            <div class="ct-info-tile">
                <small>{{ __('maritime.manifests.gross_weight_kg') }} / {{ __('maritime.manifests.total_volume_cbm') }}</small>
                <strong class="ct-tabular">{{ number_format((float) $manifest->gross_weight_kg, 2) }} kg / {{ $manifest->total_volume_cbm }} m&sup3;</strong>
            </div>
        </div>
    </section>
</div>
@endsection
