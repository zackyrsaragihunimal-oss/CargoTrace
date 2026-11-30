@props([
    'shipments' => [],
    'title' => null,
    'subtitle' => null,
    'height' => '380px',
    'single' => false,
])

<div class="ct-map-card">
    <div class="ct-map-header">
        <div>
            <h3>{{ $title ?? __('shipments.map.title') }}</h3>
            <p>{{ $subtitle ?? __('shipments.map.subtitle') }}</p>
        </div>
        <div class="ct-map-badges">
            <span class="ct-map-badge ct-map-badge-emerald">
                {{ __('shipments.map.active_routes_count', ['count' => count($shipments)]) }}
            </span>
        </div>
    </div>

    @if (empty($shipments))
        <div class="ct-map-empty">
            {{ __('shipments.map.empty_map') }}
        </div>
    @else
        <div
            class="ct-map-canvas"
            style="height: {{ $height }};"
            data-indonesia-map
            data-single="{{ $single ? 'true' : 'false' }}"
            data-shipments='@json($shipments)'
            data-label-origin="{{ __('shipments.map.origin') }}"
            data-label-destination="{{ __('shipments.map.destination') }}"
            data-label-latest="{{ __('shipments.map.latest_event') }}"
            data-label-progress="{{ __('shipments.map.progress') }}"
            data-label-no-events="{{ __('shipments.map.no_events_yet') }}"
        ></div>

        <div class="ct-map-legend">
            <span><i class="ct-dot ct-dot-origin"></i> {{ __('shipments.map.origin') }}</span>
            <span><i class="ct-dot ct-dot-event"></i> {{ __('shipments.map.latest_event') }}</span>
            <span><i class="ct-dot ct-dot-destination"></i> {{ __('shipments.map.destination') }}</span>
        </div>
    @endif

    <div class="ct-map-disclaimer">
        <span>{{ __('shipments.map.disclaimer') }}</span>
    </div>
</div>
