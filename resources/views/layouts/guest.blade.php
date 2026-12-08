<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#142B45">
    <title>@yield('title', __('app.sign_in')) | {{ __('maritime.brand_subtitle') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="ct-guest-shell">
    <aside class="ct-guest-visual">
        <img
            src="{{ asset('images/maritime/ports/id-tanjung-priok-jakarta.jpg') }}"
            alt="Pelabuhan Tanjung Priok Jakarta (CC BY-SA 4.0)"
            class="ct-guest-bg-photo"
            aria-hidden="true"
        >

        <div class="ct-sidebar-brand" style="position:relative; z-index:1; border-bottom-color:rgba(255,255,255,.12);">
            <span class="ct-brand-mark"><x-ui.icon name="anchor" /></span>
            <span class="ct-brand-text">
                <span class="ct-brand-title">CARGO<span>TRACE</span></span>
                <span class="ct-brand-sub">{{ __('maritime.brand_subtitle') }}</span>
            </span>
        </div>

        <div class="ct-guest-hero">
            <span class="ct-guest-motto">{{ __('maritime.ui.brand_motto') }}</span>
            <h1>
                {{ __('maritime.ui.guest_headline') }}<br>
                {{ __('maritime.ui.guest_subheadline') }}
            </h1>
            <p>{{ __('maritime.ui.guest_description') }}</p>

            <div class="ct-guest-highlights">
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_fleet') }}</div>
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_ports') }}</div>
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_eta') }}</div>
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_weather') }}</div>
            </div>

            <img
                src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/01_General_Authentication/jek-welcome.png') }}"
                alt="JEK - CargoTrace Mascot"
                class="ct-guest-mascot"
            >

            <x-maritime.sailing-animation context="hero" />
        </div>

        <div style="position:relative; z-index:1; font-size:12px; color:#B7CFC2;">
            {{ __('app.system_name') }} &middot; {{ __('maritime.brand_subtitle') }}
        </div>
    </aside>

    <main class="ct-guest-panel">
        <div class="ct-guest-lang">
            <div class="language-switch" role="group" aria-label="{{ __('app.language') }}">
                @foreach (['id' => 'ID', 'en' => 'EN'] as $locale => $label)
                    <form method="POST" action="{{ route('language.update') }}" style="margin:0;">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $locale }}">
                        <button
                            type="submit"
                            class="{{ app()->getLocale() === $locale ? 'is-active' : '' }}"
                            aria-label="{{ $locale === 'id' ? __('app.indonesian') : __('app.english') }}"
                            @if (app()->getLocale() === $locale) aria-current="true" @endif
                        >{{ $label }}</button>
                    </form>
                @endforeach
            </div>
        </div>

        <div class="ct-guest-mobile-brand">
            <div class="ct-guest-mobile-brand-bar">
                <span class="ct-brand-mark" style="width:32px; height:32px;"><x-ui.icon name="anchor" /></span>
                <span>CARGO<span>TRACE</span></span>
            </div>
            <div class="ct-guest-mobile-hero">
                <img
                    src="{{ asset('images/maritime/ports/id-tanjung-priok-jakarta.jpg') }}"
                    alt="Pelabuhan Tanjung Priok Jakarta"
                    class="ct-guest-mobile-port"
                >
                <img
                    src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/01_General_Authentication/jek-welcome.png') }}"
                    alt="JEK - CargoTrace Mascot"
                    class="ct-guest-mobile-mascot"
                >
            </div>
        </div>

        @yield('content')

        <footer style="margin-top:24px; font-size:12px; color:var(--ct-text-light); text-align:center;">
            &copy; {{ date('Y') }} CargoTrace Maritime. {{ __('maritime.ui.all_rights') }}
        </footer>
    </main>
</div>
</body>
</html>
