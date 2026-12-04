@extends('layouts.app')

@section('title', $manifest->manifest_number)
@section('header', __('maritime.manifests.detail_title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">B/L {{ $manifest->bill_of_lading_number ?? '-' }} &middot; {{ __('maritime.manifests.statuses.' . $manifest->customs_status) }}</span>
            <h1 class="ct-m-title">{{ $manifest->manifest_number }}</h1>
        </div>
        <div class="ct-m-actions">
            <a href="{{ route('manifests.index') }}" class="ct-btn ct-btn-outline">&larr; {{ __('maritime.common.back') }}</a>
            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('manifests.edit', $manifest) }}" class="ct-btn ct-btn-navy">{{ __('maritime.common.edit') }}</a>
            @endif
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('manifests.destroy', $manifest) }}" onsubmit="return confirm('{{ __('maritime.common.confirm_delete') }}');">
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
            <div><strong>{{ __('maritime.manifests.shipment') }}:</strong><br><a href="{{ route('shipments.show', $manifest->shipment) }}">{{ $manifest->shipment->shipment_number }}</a></div>
            <div><strong>{{ __('maritime.manifests.shipper_name') }}:</strong><br>{{ $manifest->shipper_name ?? '-' }}</div>
            <div><strong>{{ __('maritime.manifests.consignee_name') }}:</strong><br>{{ $manifest->consignee_name ?? '-' }}</div>
            <div><strong>{{ __('maritime.manifests.notify_party') }}:</strong><br>{{ $manifest->notify_party ?? '-' }}</div>
            <div><strong>{{ __('maritime.manifests.total_packages') }}:</strong><br>{{ number_format($manifest->total_packages) }}</div>
            <div><strong>{{ __('maritime.manifests.gross_weight_kg') }} / {{ __('maritime.manifests.total_volume_cbm') }}:</strong><br>{{ number_format((float) $manifest->gross_weight_kg, 2) }} kg / {{ $manifest->total_volume_cbm }} m&sup3;</div>
        </div>
    </div>
</div>
@endsection
