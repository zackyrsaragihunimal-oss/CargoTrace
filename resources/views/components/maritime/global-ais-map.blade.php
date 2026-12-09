@props([
    'config' => [],
    'demoMarkers' => [],
])

<section
    class="ct-m-card"
    id="global-ais-map"
    data-global-ais-map
    data-tiles-json-url="{{ $config['tilesJsonUrl'] ?? route('vessels.ais-global.tilejson') }}"
    data-tile-template-url="{{ $config['tileTemplateUrl'] ?? url('/vessels/ais-global/tiles/{z}/{x}/{y}') }}"
    data-stats-url="{{ $config['statsUrl'] ?? route('vessels.ais-global.stats') }}"
    data-vessel-detail-base-url="{{ $config['vesselDetailBaseUrl'] ?? url('/vessels/ais-global/vessel') }}"
    data-refresh-seconds="{{ $config['refreshSeconds'] ?? 10 }}"
    data-demo-markers='@json($demoMarkers)'
    data-label-active="{{ __('maritime.global_ais.status_active') }}"
    data-label-unavailable="{{ __('maritime.global_ais.status_unavailable') }}"
    data-label-unnamed="{{ __('maritime.global_ais.unnamed_vessel') }}"
    data-label-no-coverage="{{ __('maritime.global_ais.no_coverage_region') }}"
    data-label-unavailable-banner="{{ __('maritime.global_ais.unavailable_banner') }}"
    data-label-demo-tag="{{ __('maritime.ais.mode_mock') }}"
    data-label-click-prompt="{{ __('maritime.global_ais.click_prompt') }}"
>
    <div class="ct-m-card-header">
        <div>
            <h3>{{ __('maritime.global_ais.title') }}</h3>
            <p>{{ __('maritime.global_ais.subtitle') }}</p>
        </div>
        <div class="ct-m-actions">
            <span class="ct-pill ct-pill-navy" data-global-ais-status>
                {{ __('maritime.global_ais.connecting') }}
            </span>
            <span class="ct-pill ct-pill-teal">
                {{ __('maritime.global_ais.global_active') }}: <strong class="ct-tabular" data-global-ais-count>...</strong>
            </span>
            <span class="ct-pill ct-pill-navy">
                {{ __('maritime.global_ais.in_viewport') }}: <strong class="ct-tabular" data-global-ais-viewport-count>0</strong>
            </span>
        </div>
    </div>

    <div class="ct-global-ais-toolbar">
        <div class="ct-global-ais-regions" role="group" aria-label="{{ __('maritime.global_ais.regions_label') }}">
            @foreach ([
                'global' => __('maritime.global_ais.regions.global'),
                'indonesia' => __('maritime.global_ais.regions.indonesia'),
                'asia' => __('maritime.global_ais.regions.asia'),
                'europe' => __('maritime.global_ais.regions.europe'),
                'americas' => __('maritime.global_ais.regions.americas'),
                'other' => __('maritime.global_ais.regions.other'),
            ] as $regionKey => $regionLabel)
                <button
                    type="button"
                    class="ct-btn ct-btn-sm ct-btn-outline ct-region-btn {{ $regionKey === 'global' ? 'is-active' : '' }}"
                    data-ais-region="{{ $regionKey }}"
                >
                    {{ $regionLabel }}
                </button>
            @endforeach
        </div>

        <div class="ct-global-ais-controls">
            <label class="ct-remember" style="padding:5px 10px;">
                <input type="checkbox" data-global-ais-autorefresh checked>
                <span>{{ __('maritime.global_ais.auto_refresh', ['sec' => $config['refreshSeconds'] ?? 10]) }}</span>
            </label>
            @if (!empty($demoMarkers))
                <label class="ct-remember" style="padding:5px 10px;">
                    <input type="checkbox" data-global-ais-show-mock>
                    <span>{{ __('maritime.global_ais.show_demo_overlay') }}</span>
                </label>
            @endif
            <span class="ct-subcell" style="margin:0;">
                {{ __('maritime.global_ais.last_updated') }}: <strong class="ct-tabular" data-global-ais-updated>-</strong>
            </span>
        </div>
    </div>

    <div class="ct-alert ct-alert-warning" data-global-ais-alert hidden></div>
    <div class="ct-alert ct-alert-info" data-global-ais-nocoverage hidden>
        {{ __('maritime.global_ais.no_coverage_region') }}
    </div>

    <div class="ct-global-ais-grid">
        <div class="ct-global-ais-map-wrap">
            <div class="ct-global-ais-canvas" data-global-ais-canvas></div>
            <div class="ct-map-legend" style="border-radius:0 0 12px 12px;">
                <span><i class="ct-dot" style="background:#15966B;"></i> {{ __('maritime.ais.statuses.LIVE') }} (&le;15m)</span>
                <span><i class="ct-dot" style="background:#F2B544;"></i> {{ __('maritime.ais.statuses.DELAYED') }} (&le;3j)</span>
                <span><i class="ct-dot" style="background:#E11D48;"></i> {{ __('maritime.ais.statuses.STALE') }} (&le;24j)</span>
                <span><i class="ct-dot" style="background:#64748B;"></i> {{ __('maritime.ais.statuses.UNAVAILABLE') }}</span>
                <span><i class="ct-dot ct-dot-ais-mock"></i> {{ __('maritime.ais.statuses.MOCK') }}</span>
            </div>
        </div>

        <aside class="ct-global-ais-inspector" data-global-ais-inspector>
            <div class="ct-global-ais-empty">
                <strong>{{ __('maritime.global_ais.inspector_title') }}</strong>
                <p>{{ __('maritime.global_ais.click_prompt') }}</p>
                <div class="ct-global-ais-source-note">
                    {{ __('maritime.global_ais.source_note') }}
                    <a href="https://openwaters.io/ais/#license" target="_blank" rel="noopener noreferrer">Open Waters AIS</a>.
                </div>
            </div>
        </aside>
    </div>
</section>
