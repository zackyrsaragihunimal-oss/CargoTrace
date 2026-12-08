@extends('layouts.app')

@section('title', __('shipments.page_title'))
@section('header', __('shipments.page_title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('app.shipments')"
        :title="__('shipments.list_title')"
        :subtitle="__('shipments.list_description')"
    >
        @if (in_array(auth()->user()->role, ['admin', 'operator'], true))
            <x-slot:actions>
                <a href="{{ route('shipments.create') }}" class="ct-btn ct-btn-primary">
                    <x-ui.icon name="plus" />
                    <span>{{ __('shipments.create_button') }}</span>
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('shipments.index') }}" class="ct-m-filter-bar">
            <div style="flex:1; min-width:210px;">
                <input
                    type="text"
                    name="search"
                    class="ct-input"
                    placeholder="{{ __('shipments.search_placeholder') }}"
                    value="{{ $search }}"
                >
            </div>

            <select name="status" class="ct-select">
                <option value="">{{ __('shipments.all_statuses') }}</option>
                @foreach (['CREATED', 'BOOKED', 'PENDING', 'PICKED_UP', 'IN_TRANSIT', 'ARRIVED', 'DELIVERED', 'CANCELLED'] as $shipmentStatus)
                    <option value="{{ $shipmentStatus }}" @selected($status === $shipmentStatus)>
                        {{ __('shipments.statuses.' . $shipmentStatus) }}
                    </option>
                @endforeach
            </select>

            <select name="carrier_id" class="ct-select">
                <option value="">{{ __('shipments.all_carriers') }}</option>
                @foreach ($carriers ?? [] as $carrier)
                    <option value="{{ $carrier->id }}" @selected((string) ($carrierId ?? '') === (string) $carrier->id)>
                        {{ $carrier->name }}
                    </option>
                @endforeach
            </select>

            <label class="ct-remember" style="padding:6px 10px;">
                <input type="checkbox" name="delayed" value="1" @checked(!empty($delayedOnly))>
                <span>{{ __('shipments.delayed_only') }}</span>
            </label>

            <button type="submit" class="ct-btn ct-btn-primary ct-btn-sm">{{ __('shipments.search') }}</button>

            @if ($search || $status || $carrierId || !empty($delayedOnly))
                <a href="{{ route('shipments.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('shipments.reset') }}</a>
            @endif
        </form>

        @if ($shipments->isEmpty())
            <x-ui.empty-state
                :title="__('shipments.empty_title')"
                :description="trim(__('shipments.empty_description') . ' ' . __('shipments.empty_hint'))"
                mascot="images/CargoTrace_JEK_Mascot_Pack/06_Empty_States_System/jek-searching.png"
            />
        @else
            <div class="ct-m-table-wrap">
                <table class="ct-m-table">
                    <thead>
                        <tr>
                            <th>{{ __('shipments.columns.shipment') }}</th>
                            <th>{{ __('shipments.columns.customer') }}</th>
                            <th>{{ __('shipments.columns.route') }}</th>
                            <th>{{ __('shipments.columns.cargo_type') }}</th>
                            <th>{{ __('shipments.columns.carrier') }}</th>
                            <th>{{ __('shipments.columns.estimated_arrival') }}</th>
                            <th>{{ __('shipments.columns.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shipments as $shipment)
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                        <a href="{{ route('shipments.show', $shipment->id) }}">{{ $shipment->shipment_number }}</a>
                                        <span class="ct-data-tag {{ $shipment->isDemoRecord() ? 'ct-data-tag-demo' : 'ct-data-tag-operational' }}">
                                            {{ $shipment->isDemoRecord() ? __('maritime.common.demo_data') : __('maritime.common.operational_data') }}
                                        </span>
                                    </div>
                                    <span class="ct-subcell">ID: {{ $shipment->id }}</span>
                                </td>
                                <td>{{ $shipment->customer->name ?? __('shipments.unavailable') }}</td>
                                <td>
                                    <strong>{{ $shipment->originLocation->city ?? '-' }} &rarr; {{ $shipment->destinationLocation->city ?? '-' }}</strong>
                                    <span class="ct-subcell">
                                        {{ $shipment->originLocation->country ?? '-' }}
                                        {{ __('shipments.route_to') }}
                                        {{ $shipment->destinationLocation->country ?? '-' }}
                                    </span>
                                </td>
                                <td>{{ $shipment->cargo_type }}</td>
                                <td>{{ $shipment->carrier->name ?? '-' }}</td>
                                <td class="ct-tabular">
                                    {{ optional($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)->format('d M Y H:i') ?? '-' }}
                                </td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$shipment->current_status"
                                        :label="__('shipments.statuses.' . $shipment->current_status)"
                                    />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">
            {{ $shipments->links() }}
        </div>
    </section>
</div>
@endsection
