@props([
    'shipments' => [],
    'ports' => [],
    'title' => null,
    'subtitle' => null,
    'height' => '360px',
    'single' => false,
])

<div class="ct-map-card">
    <div class="ct-map-header">
        <div>
            <h3>{{ $title ?? __('shipments.map.title') }}</h3>
            <p>{{ $subtitle ?? __('shipments.map.subtitle') }}</p>
        </div>
        <span class="ct-map-badge">
            {{ __('shipments.map.active_routes_count', ['count' => count($shipments)]) }}
        </span>
    </div>

    @if (empty($shipments) && empty($ports))
        <x-ui.empty-state
            :title="__('shipments.map.empty_map')"
            mascot="images/CargoTrace_JEK_Mascot_Pack/03_Tracking_Map/jek-map-pointing.png"
        />
    @else
        <div
            class="ct-map-canvas"
            style="height: {{ $height }};"
            data-indonesia-map
            data-single="{{ $single ? 'true' : 'false' }}"
            data-shipments='@json($shipments)'
            data-ports='@json($ports)'
            data-label-origin="{{ __('shipments.map.origin') }}"
            data-label-destination="{{ __('shipments.map.destination') }}"
            data-label-latest="{{ __('shipments.map.latest_event') }}"
            data-label-progress="{{ __('shipments.map.progress') }}"
            data-label-no-events="{{ __('shipments.map.no_events_yet') }}"
            data-label-ais-real="{{ __('maritime.ui.ais_real_marker') }}"
            data-label-ais-mock="{{ __('maritime.ui.ais_mock_marker') }}"
            data-label-transit="{{ __('shipments.map.transit_port') }}"
            data-label-status="{{ __('shipments.map.status') }}"
            data-label-speed="{{ __('shipments.map.speed') }}"
            data-label-course="{{ __('shipments.map.course') }}"
        ></div>

        <div class="ct-map-legend">
            <span><i class="ct-dot ct-dot-origin"></i> {{ __('shipments.map.origin') }}</span>
            <span><i class="ct-dot ct-dot-event"></i> {{ __('shipments.map.latest_event') }}</span>
            <span><i class="ct-dot ct-dot-destination"></i> {{ __('shipments.map.destination') }}</span>
            <span><i class="ct-dot ct-dot-ais"></i> {{ __('maritime.ui.ais_real_marker') }}</span>
            <span><i class="ct-dot ct-dot-ais-mock"></i> {{ __('maritime.ui.ais_mock_marker') }}</span>
        </div>

        @if (empty($shipments))
            <div class="ct-map-disclaimer" style="background:#F8FAFC; border-top:1px solid var(--ct-border); color:#475569;">
                {{ __('shipments.map.empty_map') }}
            </div>
        @endif
    @endif

    <div class="ct-map-disclaimer">
        {{ __('shipments.map.disclaimer') }}
    </div>
</div>
