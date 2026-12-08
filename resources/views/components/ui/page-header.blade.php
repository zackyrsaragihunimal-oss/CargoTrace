@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'icon' => 'anchor',
])

<div class="ct-m-header">
    <div class="ct-m-header-left">
        @if ($icon)
            <div class="ct-m-header-emblem" aria-hidden="true">
                <x-ui.icon :name="$icon" :size="20" />
            </div>
        @endif
        <div class="ct-m-header-copy">
            @if ($eyebrow)
                <span class="ct-m-eyebrow">{{ $eyebrow }}</span>
            @endif
            <h1 class="ct-m-title">{{ $title }}</h1>
            @if ($subtitle)
                <p class="ct-m-subtitle">{{ $subtitle }}</p>
            @endif
            @if (isset($meta))
                <div class="ct-m-header-meta">{{ $meta }}</div>
            @endif
        </div>
    </div>

    @if (isset($actions))
        <div class="ct-m-actions">
            {{ $actions }}
        </div>
    @endif
</div>
