@props([
    'label',
    'value' => 0,
    'meta' => null,
    'icon' => 'shipments',
    'tone' => 'emerald',
    'href' => null,
    'statKey' => null,
])

@php
    $iconClass = match ($tone) {
        'navy' => 'ct-kpi-icon ct-kpi-icon-navy',
        'teal' => 'ct-kpi-icon ct-kpi-icon-teal',
        'amber' => 'ct-kpi-icon ct-kpi-icon-amber',
        'coral', 'red' => 'ct-kpi-icon ct-kpi-icon-coral',
        'violet' => 'ct-kpi-icon ct-kpi-icon-violet',
        'sky' => 'ct-kpi-icon ct-kpi-icon-sky',
        default => 'ct-kpi-icon',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" class="ct-m-kpi">
        <div class="ct-kpi-top">
            <span class="ct-m-kpi-label">{{ $label }}</span>
            <span class="{{ $iconClass }}"><x-ui.icon :name="$icon" /></span>
        </div>
        <strong class="ct-m-kpi-value" @if ($statKey) data-stat="{{ $statKey }}" @endif>{{ $value }}</strong>
        @if ($meta)
            <span class="ct-m-kpi-meta">{{ $meta }}</span>
        @endif
    </a>
@else
    <article class="ct-m-kpi">
        <div class="ct-kpi-top">
            <span class="ct-m-kpi-label">{{ $label }}</span>
            <span class="{{ $iconClass }}"><x-ui.icon :name="$icon" /></span>
        </div>
        <strong class="ct-m-kpi-value" @if ($statKey) data-stat="{{ $statKey }}" @endif>{{ $value }}</strong>
        @if ($meta)
            <span class="ct-m-kpi-meta">{{ $meta }}</span>
        @endif
    </article>
@endif
