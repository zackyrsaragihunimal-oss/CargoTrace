<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#142B45">
    <title>CargoTrace Maritime | {{ __('maritime.brand_subtitle') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ct-welcome-page" style="background-image: linear-gradient(155deg, rgba(13,30,49,0.92) 0%, rgba(20,43,69,0.88) 54%, rgba(26,78,72,0.86) 100%), url('{{ asset('images/maritime/ports/id-tanjung-priok-jakarta.jpg') }}'); background-size: cover; background-position: center;">
    <header class="ct-welcome-nav">
        <div class="ct-sidebar-brand" style="border-bottom:0; padding:0;">
            <span class="ct-brand-mark"><x-ui.icon name="anchor" /></span>
            <span class="ct-brand-text">
                <span class="ct-brand-title">CARGO<span>TRACE</span></span>
                <span class="ct-brand-sub">{{ __('maritime.brand_subtitle') }}</span>
            </span>
        </div>

        <div class="ct-m-actions">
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

            @auth
                <a href="{{ route('dashboard') }}" class="ct-btn ct-btn-primary ct-btn-sm">
                    {{ __('maritime.ui.welcome_cta_dashboard') }}
                </a>
            @else
                <a href="{{ route('login') }}" class="ct-btn ct-btn-primary ct-btn-sm">
                    {{ __('app.sign_in') }}
                </a>
            @endauth
        </div>
    </header>

    <main class="ct-welcome-main">
        <section>
            <span class="ct-hero-eyebrow">{{ __('app.system_name') }}</span>
            <h1 style="margin:12px 0 14px; font-size:clamp(30px, 4vw, 44px); font-weight:850; letter-spacing:-0.03em; line-height:1.12;">
                {{ __('maritime.ui.guest_headline') }}<br>
                {{ __('maritime.ui.guest_subheadline') }}
            </h1>
            <p style="margin:0 0 24px; color:#D2E3DC; font-size:15px; line-height:1.75; max-width:580px;">
                {{ __('maritime.ui.guest_description') }}
            </p>

            <div class="ct-guest-highlights" style="max-width:580px;">
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_fleet') }}</div>
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_ports') }}</div>
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_eta') }}</div>
                <div class="ct-guest-highlight">{{ __('maritime.ui.highlight_weather') }}</div>
            </div>

            <div class="ct-m-actions" style="margin-top:24px;">
                @auth
                    <a href="{{ route('dashboard') }}" class="ct-btn ct-btn-primary">
                        <span>{{ __('maritime.ui.welcome_cta_dashboard') }}</span>
                        <x-ui.icon name="arrow-right" />
                    </a>
                @else
                    <a href="{{ route('login') }}" class="ct-btn ct-btn-primary">
                        <span>{{ __('maritime.ui.welcome_cta_login') }}</span>
                        <x-ui.icon name="arrow-right" />
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="ct-btn ct-btn-outline">
                            {{ __('maritime.ui.welcome_cta_register') }}
                        </a>
                    @endif
                @endauth
            </div>
        </section>

        <aside class="ct-welcome-card">
            <x-maritime.sailing-animation context="hero" />
            <img
                src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/01_General_Authentication/jek-welcome.png') }}"
                alt="JEK - CargoTrace Maritime Mascot"
                style="width:min(260px, 78%); height:auto; margin:0 auto 14px; object-fit:contain; filter:drop-shadow(0 18px 30px rgba(0,0,0,0.35));"
            >
            <strong style="display:block; font-size:15px; font-weight:800; color:#fff;">CargoTrace Maritime</strong>
            <span style="display:block; margin-top:4px; font-size:12px; color:#B7CFC2;">{{ __('maritime.brand_subtitle') }}</span>
        </aside>
    </main>

    <footer style="padding:18px 24px; border-top:1px solid rgba(255,255,255,0.1); text-align:center; font-size:12px; color:#B7CFC2;">
        &copy; {{ date('Y') }} CargoTrace Maritime. {{ __('maritime.ui.all_rights') }}
    </footer>
</body>
</html>
