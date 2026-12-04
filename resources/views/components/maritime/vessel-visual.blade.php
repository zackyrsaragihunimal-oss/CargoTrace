@props([
    'vessel' => null,
    'variant' => 'showcase', // 'showcase' | 'thumb'
])

@php
    $imo = strtoupper((string) ($vessel?->imo_number ?? ''));
    $verified = $imo !== '' ? config("maritime_media.vessels.{$imo}") : null;
    $hasVerifiedPhoto = is_array($verified)
        && !empty($verified['path'])
        && is_file(public_path($verified['path']));

    $vesselType = (string) ($vessel?->vessel_type ?? 'CONTAINER_SHIP');
    $typeLabel = \Illuminate\Support\Facades\Lang::has('maritime.vessels.types.' . $vesselType)
        ? __('maritime.vessels.types.' . $vesselType)
        : $vesselType;
@endphp

@if ($variant === 'thumb')
    @if ($hasVerifiedPhoto)
        <img src="{{ asset($verified['path']) }}" alt="{{ $vessel?->name ?? 'Vessel' }}" class="ct-ship-thumb" loading="lazy">
    @else
        <div
            class="ct-vessel-thumb-svg"
            title="{{ __('maritime.ui.vessel_illustration_hint', ['type' => $typeLabel]) }}"
            aria-label="{{ __('maritime.ui.vessel_illustration_hint', ['type' => $typeLabel]) }}"
        >
            <x-ui.icon name="vessel" :size="16" />
        </div>
    @endif
@else
    @if ($hasVerifiedPhoto)
        <div class="ct-photo-frame">
            <img src="{{ asset($verified['path']) }}" alt="{{ $vessel?->name ?? 'Vessel' }}">
            <div class="ct-photo-caption">
                <span>{{ $vessel?->name }}</span>
                <span>{{ $verified['author'] ?? 'Verified' }} &middot; {{ $verified['license'] ?? '' }}</span>
            </div>
        </div>
    @else
        <div class="ct-photo-frame ct-vessel-illustration" role="img" aria-label="{{ __('maritime.ui.vessel_illustration_hint', ['type' => $typeLabel]) }}">
            <div class="ct-vessel-illustration-badge">
                <span>{{ __('maritime.ui.vessel_illustration_badge') }}</span>
                <span>{{ $typeLabel }}</span>
            </div>

            <svg viewBox="0 0 360 165" class="ct-vessel-blueprint-svg" aria-hidden="true">
                <defs>
                    <pattern id="ctMarineGrid" width="24" height="24" patternUnits="userSpaceOnUse">
                        <path d="M 24 0 L 0 0 0 24" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="1"/>
                    </pattern>
                </defs>
                <rect width="360" height="165" fill="url(#ctMarineGrid)"/>
                <!-- Ocean waterline -->
                <path d="M0 124 Q 45 119 90 124 T 180 124 T 270 124 T 360 124 L 360 165 L 0 165 Z" fill="rgba(40,122,87,0.22)"/>
                <path d="M0 124 Q 45 119 90 124 T 180 124 T 270 124 T 360 124" fill="none" stroke="rgba(167,231,197,0.45)" stroke-width="1.5"/>

                @if ($vesselType === 'RORO')
                    <!-- Ro-Ro Superstructure -->
                    <path d="M46 122 L60 100 L292 100 L318 112 L306 122 Z" fill="#1E4368" stroke="#9BD7BA" stroke-width="1.5"/>
                    <rect x="74" y="76" width="186" height="24" rx="2" fill="#285884" stroke="rgba(255,255,255,0.45)" stroke-width="1.2"/>
                    <rect x="86" y="54" width="38" height="22" rx="2" fill="#FFFFFF" fill-opacity="0.92"/>
                    <rect x="92" y="60" width="22" height="7" fill="#142B45"/>
                    <rect x="108" y="42" width="10" height="12" fill="#287A57"/>
                @elseif ($vesselType === 'BULK_CARRIER')
                    <!-- Bulk Carrier with hatches & cranes -->
                    <path d="M42 122 L54 102 L292 102 L320 96 L306 122 Z" fill="#1E4368" stroke="#9BD7BA" stroke-width="1.5"/>
                    <rect x="54" y="66" width="36" height="36" rx="2" fill="#FFFFFF" fill-opacity="0.92"/>
                    <rect x="64" y="72" width="20" height="8" fill="#142B45"/>
                    <rect x="60" y="50" width="11" height="16" fill="#287A57"/>
                    <rect x="108" y="93" width="46" height="9" fill="#3B82F6" fill-opacity="0.45" stroke="#93C5FD"/>
                    <rect x="164" y="93" width="46" height="9" fill="#3B82F6" fill-opacity="0.45" stroke="#93C5FD"/>
                    <rect x="220" y="93" width="46" height="9" fill="#3B82F6" fill-opacity="0.45" stroke="#93C5FD"/>
                    <line x1="158" y1="102" x2="176" y2="68" stroke="#D1FAE5" stroke-width="2"/>
                    <line x1="214" y1="102" x2="232" y2="68" stroke="#D1FAE5" stroke-width="2"/>
                @elseif ($vesselType === 'FEEDER')
                    <!-- Compact Nusantara Feeder -->
                    <path d="M56 122 L68 103 L278 103 L304 96 L292 122 Z" fill="#1E4368" stroke="#9BD7BA" stroke-width="1.5"/>
                    <rect x="68" y="68" width="32" height="35" rx="2" fill="#FFFFFF" fill-opacity="0.92"/>
                    <rect x="74" y="74" width="20" height="7" fill="#142B45"/>
                    <rect x="74" y="53" width="9" height="15" fill="#287A57"/>
                    <!-- 2-tier containers -->
                    <rect x="112" y="90" width="36" height="13" rx="1" fill="#287A57" stroke="#A7E7C5"/>
                    <rect x="150" y="90" width="36" height="13" rx="1" fill="#0EA5E9" stroke="#BAE6FD"/>
                    <rect x="188" y="90" width="36" height="13" rx="1" fill="#287A57" stroke="#A7E7C5"/>
                    <rect x="226" y="90" width="36" height="13" rx="1" fill="#F59E0B" stroke="#FDE68A"/>
                    <rect x="131" y="77" width="36" height="13" rx="1" fill="#0EA5E9" stroke="#BAE6FD"/>
                    <rect x="169" y="77" width="36" height="13" rx="1" fill="#287A57" stroke="#A7E7C5"/>
                    <rect x="207" y="77" width="36" height="13" rx="1" fill="#3B82F6" stroke="#BFDBFE"/>
                @else
                    <!-- Ocean Container Ship -->
                    <path d="M36 122 L50 100 L294 100 L326 92 L310 122 Z" fill="#1E4368" stroke="#9BD7BA" stroke-width="1.5"/>
                    <rect x="64" y="62" width="34" height="38" rx="2" fill="#FFFFFF" fill-opacity="0.92"/>
                    <rect x="70" y="69" width="22" height="8" fill="#142B45"/>
                    <rect x="70" y="46" width="10" height="16" fill="#287A57"/>
                    <rect x="108" y="88" width="34" height="12" rx="1" fill="#287A57" stroke="#A7E7C5"/>
                    <rect x="144" y="88" width="34" height="12" rx="1" fill="#0EA5E9" stroke="#BAE6FD"/>
                    <rect x="180" y="88" width="34" height="12" rx="1" fill="#287A57" stroke="#A7E7C5"/>
                    <rect x="216" y="88" width="34" height="12" rx="1" fill="#F59E0B" stroke="#FDE68A"/>
                    <rect x="252" y="88" width="34" height="12" rx="1" fill="#0EA5E9" stroke="#BAE6FD"/>
                    <rect x="122" y="76" width="34" height="12" rx="1" fill="#F59E0B" stroke="#FDE68A"/>
                    <rect x="158" y="76" width="34" height="12" rx="1" fill="#287A57" stroke="#A7E7C5"/>
                    <rect x="194" y="76" width="34" height="12" rx="1" fill="#0EA5E9" stroke="#BAE6FD"/>
                    <rect x="230" y="76" width="34" height="12" rx="1" fill="#287A57" stroke="#A7E7C5"/>
                    <rect x="158" y="64" width="34" height="12" rx="1" fill="#0EA5E9" stroke="#BAE6FD"/>
                    <rect x="194" y="64" width="34" height="12" rx="1" fill="#F59E0B" stroke="#FDE68A"/>
                @endif
            </svg>

            <div class="ct-photo-caption">
                <span>{{ $vessel?->name ?? $typeLabel }}</span>
                <span>{{ __('maritime.ui.photo_unavailable') }}</span>
            </div>
        </div>
    @endif
@endif
