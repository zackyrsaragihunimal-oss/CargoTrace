@props([
    'context' => 'corridor', // 'hero' | 'corridor' | 'voyage'
    'poster' => 'images/maritime/ports/id-tanjung-priok-jakarta.jpg',
])

@php
    $foundAsset = null;
    $assetType = null;

    foreach (['animations', 'videos'] as $folder) {
        $dir = public_path($folder);
        if (! is_dir($dir)) {
            continue;
        }

        foreach (['sailing-ship', 'ship-sailing', 'kapal-berlayar', '*'] as $pattern) {
            foreach (['webm', 'mp4', 'gif', 'webp', 'apng', 'svg'] as $ext) {
                $matches = glob($dir . DIRECTORY_SEPARATOR . $pattern . '.' . $ext) ?: [];
                if (! empty($matches) && is_file($matches[0])) {
                    $foundAsset = $folder . '/' . basename($matches[0]);
                    $assetType = in_array($ext, ['mp4', 'webm'], true) ? 'video' : 'image';
                    $foundMime = $ext === 'webm' ? 'video/webm' : 'video/mp4';
                    break 3;
                }
            }
        }
    }
@endphp

@if ($foundAsset)
    <div class="ct-sail-anim ct-sail-anim-{{ $context }}" data-ct-sailing-animation>
        @if ($assetType === 'video')
            <video
                class="ct-sail-media"
                autoplay
                loop
                muted
                playsinline
                preload="metadata"
                poster="{{ asset($poster) }}"
                aria-label="{{ __('maritime.ui.sailing_animation_label') }}"
            >
                <source src="{{ asset($foundAsset) }}" type="{{ $foundMime }}">
                <img src="{{ asset($poster) }}" alt="{{ __('maritime.ui.sailing_animation_label') }}" class="ct-sail-media">
            </video>
        @else
            <img
                src="{{ asset($foundAsset) }}"
                alt="{{ __('maritime.ui.sailing_animation_label') }}"
                class="ct-sail-media"
                loading="lazy"
            >
        @endif

        <span class="ct-sail-caption">{{ __('maritime.ui.sailing_animation_note') }}</span>
    </div>
@endif
