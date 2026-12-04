@props([
    'status' => '',
    'label' => null,
    'tone' => null,
    'pulse' => false,
])

@php
    $code = strtoupper((string) $status);
    $resolvedTone = $tone ?? match ($code) {
        'DELIVERED', 'CLEARED', 'RESOLVED', 'LIVE', 'ACTIVE', 'COMPLETED' => 'emerald',
        'IN_TRANSIT', 'UNDERWAY', 'AT_SEA', 'IN_PROGRESS', 'BOARDING_CARGO' => 'sky',
        'DELAYED', 'OPEN', 'MEDIUM', 'HIGH', 'HOLD', 'SUBMITTED' => 'amber',
        'CANCELLED', 'CRITICAL', 'INACTIVE', 'STOPPED' => 'red',
        'BOOKED', 'SCHEDULED', 'PICKED_UP', 'ARRIVED', 'IN_PORT' => 'navy',
        default => 'slate',
    };

    $pillClass = match ($resolvedTone) {
        'navy' => 'ct-pill ct-pill-navy',
        'sky' => 'ct-pill ct-pill-sky',
        'amber' => 'ct-pill ct-pill-amber',
        'red' => 'ct-pill ct-pill-red',
        'slate' => 'ct-pill ct-pill-slate',
        default => 'ct-pill',
    };
@endphp

<span {{ $attributes->merge(['class' => $pillClass]) }}>
    @if ($pulse && $code === 'LIVE')
        <span class="ct-live-dot" aria-hidden="true"></span>
    @endif
    {{ $label ?? str_replace('_', ' ', $status ?: '-') }}
</span>
