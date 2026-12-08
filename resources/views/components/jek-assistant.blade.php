@props([
    'role' => 'customer',
    'userName' => '',
    'metrics' => [],
    'mascotPath' => 'images/CargoTrace_JEK_Mascot_Pack/04_Dashboard_Roles/jek-customer.png',
])

@php
    $greeting = match ($role) {
        'admin' => __('jek.greetings.admin', [
            'name' => $userName,
            'active' => $metrics['active'] ?? 0,
            'exceptions' => $metrics['exceptions'] ?? 0,
        ]),
        'operator' => __('jek.greetings.operator', [
            'name' => $userName,
            'assigned' => $metrics['assigned'] ?? 0,
            'open' => $metrics['open'] ?? 0,
            'today' => $metrics['today'] ?? 0,
        ]),
        default => __('jek.greetings.customer', [
            'name' => $userName,
            'total' => $metrics['total'] ?? 0,
            'active' => $metrics['active'] ?? 0,
            'unread' => $metrics['unread'] ?? 0,
        ]),
    };

    $infoCards = __('jek.info_cards.' . $role);
    $quickQuestions = __('jek.quick_questions.' . $role);
    $quickAnswers = __('jek.quick_answers.' . $role);
@endphp

<section class="ct-jek-assistant" data-jek-assistant aria-label="{{ __('jek.assistant_name') }}">
    <div class="ct-jek-head">
        <div class="ct-jek-identity">
            <img src="{{ asset($mascotPath) }}" alt="{{ __('jek.assistant_name') }}" class="ct-jek-avatar">
            <div>
                <div class="ct-jek-title-row">
                    <strong>{{ __('jek.assistant_name') }}</strong>
                    <span class="ct-jek-badge">{{ __('jek.badges.' . $role) }}</span>
                    <span class="ct-jek-badge ct-jek-badge-soft">{{ __('jek.info_mode_badge') }}</span>
                </div>
                <p class="ct-jek-greeting">{{ $greeting }}</p>
            </div>
        </div>

        <div class="ct-m-actions">
            <div class="ct-jek-mode-tabs" role="tablist">
                <button type="button" class="ct-jek-tab is-active" data-jek-tab="summary" role="tab" aria-selected="true">
                    {{ __('jek.modes.summary') }}
                </button>
                <button type="button" class="ct-jek-tab" data-jek-tab="info" role="tab" aria-selected="false">
                    {{ __('jek.modes.info') }}
                </button>
            </div>
            <button type="button" class="ct-btn ct-btn-sm ct-btn-outline" data-jek-toggle aria-expanded="false">
                <span data-jek-toggle-label-open>{{ __('jek.prompt_label') }} &#9662;</span>
                <span data-jek-toggle-label-close hidden>&times; {{ __('app.close') }}</span>
            </button>
        </div>
    </div>

    <div class="ct-jek-drawer" data-jek-drawer hidden>
        <div class="ct-jek-panel is-active" data-jek-panel="summary">
            <div class="ct-jek-qa-label">{{ __('jek.prompt_label') }}</div>
            <div class="ct-jek-chips">
                @foreach ($quickQuestions as $key => $question)
                    <button
                        type="button"
                        class="ct-jek-chip"
                        data-jek-question="{{ $key }}"
                        data-jek-answer="{{ $quickAnswers[$key] ?? '' }}"
                    >
                        {{ $question }}
                    </button>
                @endforeach
            </div>
            <div class="ct-jek-answer" data-jek-answer-box hidden></div>

            <div class="ct-jek-links">
                @if (in_array($role, ['admin', 'operator'], true))
                    <a href="{{ route('shipments.create') }}">{{ __('jek.quick_links.create_shipment') }}</a>
                @endif
                <a href="{{ route('shipments.index') }}">{{ __('jek.quick_links.view_shipments') }}</a>
                <a href="{{ route('voyages.index') }}">{{ __('maritime.menu.voyages') }}</a>
                <a href="{{ route('ports.index') }}">{{ __('maritime.menu.ports') }}</a>
                <a href="{{ route('exceptions.index') }}">{{ __('jek.quick_links.view_exceptions') }}</a>
                <a href="{{ route('notifications.index') }}">{{ __('jek.quick_links.view_notifications') }}</a>
            </div>
        </div>

        <div class="ct-jek-panel" data-jek-panel="info" hidden>
            <div class="ct-jek-info-grid">
                @foreach ($infoCards as $card)
                    <article class="ct-jek-info-card">
                        <h4>{{ $card['title'] }}</h4>
                        <p>{{ $card['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>
