@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
])

<div class="ct-m-header">
    <div>
        @if ($eyebrow)
            <span class="ct-m-eyebrow">{{ $eyebrow }}</span>
        @endif
        <h1 class="ct-m-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="ct-m-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="ct-m-actions">
            {{ $actions }}
        </div>
    @endif
</div>
