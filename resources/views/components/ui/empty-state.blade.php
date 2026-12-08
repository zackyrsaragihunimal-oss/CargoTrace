@props([
    'title',
    'description' => null,
    'mascot' => 'images/CargoTrace_JEK_Mascot_Pack/06_Empty_States_System/jek-empty.png',
    'compact' => false,
])

<div class="{{ $compact ? 'ct-empty-compact' : 'ct-empty-box' }}">
    <img src="{{ asset($mascot) }}" alt="JEK CargoTrace">
    <div>
        <h4>{{ $title }}</h4>
        @if ($description)
            <p>{{ $description }}</p>
        @endif
        @if (isset($actions))
            <div style="margin-top:{{ $compact ? '8px' : '14px' }};">
                {{ $actions }}
            </div>
        @endif
    </div>
</div>
