@props([
    'title',
    'description' => null,
    'mascot' => 'images/CargoTrace_JEK_Mascot_Pack/06_Empty_States_System/jek-empty.png',
])

<div class="ct-empty-box">
    <img src="{{ asset($mascot) }}" alt="JEK CargoTrace">
    <h4>{{ $title }}</h4>
    @if ($description)
        <p>{{ $description }}</p>
    @endif
    @if (isset($actions))
        <div style="margin-top:14px;">
            {{ $actions }}
        </div>
    @endif
</div>
