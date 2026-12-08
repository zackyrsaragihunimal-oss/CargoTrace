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
        'AT_SEA', 'BOARDING_CARGO', 'CARGO_RELEASED', 'CUSTOMS_INSPECTION', 'IN_PORT' => 'teal',
        'IN_TRANSIT', 'UNDERWAY', 'IN_PROGRESS', 'VESSEL_DEPARTED', 'LOADING' => 'sky',
        'MOCK' => 'violet',
        'DELAYED', 'OPEN', 'MEDIUM', 'HIGH', 'HOLD', 'SUBMITTED', 'STALE' => 'amber',
        'CANCELLED', 'CRITICAL', 'INACTIVE', 'STOPPED', 'UNAVAILABLE', 'OFFLINE', 'ERROR' => 'red',
        'BOOKED', 'SCHEDULED', 'PICKED_UP', 'ARRIVED', 'CREATED' => 'navy',
        'NO_COVERAGE', 'AWAITING_API_KEY' => 'slate',
        default => 'slate',
    };

    $pillClass = match ($resolvedTone) {
        'navy' => 'ct-pill ct-pill-navy',
        'teal' => 'ct-pill ct-pill-teal',
        'sky' => 'ct-pill ct-pill-sky',
        'amber' => 'ct-pill ct-pill-amber',
        'red', 'coral' => 'ct-pill ct-pill-red',
        'violet' => 'ct-pill ct-pill-violet',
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
