@props([
    'port' => null,
    'variant' => 'showcase', // 'showcase' | 'thumb' | 'card'
])

@php
    $unlocode = strtoupper((string) ($port?->unlocode ?? ''));
    $entry = $unlocode !== '' ? config("maritime_media.ports.{$unlocode}") : null;
    $hasVerifiedPhoto = is_array($entry)
        && !empty($entry['path'])
        && is_file(public_path($entry['path']));
@endphp

@if ($variant === 'thumb')
    @if ($hasVerifiedPhoto)
        <img
            src="{{ asset($entry['path']) }}"
            alt="{{ $port?->name ?? 'Port' }}"
            class="ct-ship-thumb"
            loading="lazy"
            style="object-position: {{ $entry['object_position'] ?? 'center center' }};"
        >
    @else
        <div
            class="ct-thumb-placeholder"
            title="{{ __('maritime.ui.photo_unavailable') }}"
            aria-label="{{ __('maritime.ui.photo_unavailable') }}"
        >
            <x-ui.icon name="anchor" :size="14" />
        </div>
    @endif
@elseif ($variant === 'card')
    @if ($hasVerifiedPhoto)
        <img
            src="{{ asset($entry['path']) }}"
            alt="{{ $port?->name ?? '' }}"
            loading="lazy"
            style="object-position: {{ $entry['object_position'] ?? 'center center' }};"
        >
        <span class="ct-gallery-label">
            <strong>{{ $port?->name }}</strong>
            <small>{{ $unlocode }} &middot; {{ $entry['author'] }} ({{ $entry['license'] }})</small>
        </span>
    @else
        <div class="ct-photo-placeholder ct-photo-placeholder-compact">
            <x-ui.icon name="anchor" :size="24" />
            <span>{{ __('maritime.ui.photo_unavailable') }}</span>
        </div>
    @endif
@else
    @if ($hasVerifiedPhoto)
        <div class="ct-photo-frame">
            <img
                src="{{ asset($entry['path']) }}"
                alt="{{ $port?->name ?? 'Port' }}"
                style="object-position: {{ $entry['object_position'] ?? 'center center' }};"
            >
            <div class="ct-photo-caption">
                <span>{{ $port?->name }}</span>
                <span class="ct-tabular">{{ $entry['author'] }} &middot; {{ $entry['license'] }}</span>
            </div>
        </div>
    @else
        <div class="ct-photo-frame ct-photo-placeholder-frame" role="img" aria-label="{{ __('maritime.ui.photo_unavailable') }}">
            <div class="ct-photo-placeholder">
                <div class="ct-photo-placeholder-icon">
                    <x-ui.icon name="anchor" :size="30" />
                </div>
                <strong>{{ __('maritime.ui.photo_unavailable') }}</strong>
                <small>{{ __('maritime.ui.photo_unavailable_hint') }}</small>
            </div>
        </div>
    @endif
@endif
