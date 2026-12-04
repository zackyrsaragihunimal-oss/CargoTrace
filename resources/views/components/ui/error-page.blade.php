@props([
    'code' => '404',
    'title',
    'message',
    'mascot' => 'images/CargoTrace_JEK_Mascot_Pack/06_Empty_States_System/jek-searching.png',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#142B45">
    <title>{{ $code }} &middot; {{ $title }} | CargoTrace Maritime</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="ct-error-page">
    <main class="ct-error-shell">
        <div class="ct-error-brand">
            <span class="ct-brand-mark"><x-ui.icon name="anchor" :size="18" /></span>
            <span class="ct-brand-text">
                <span class="ct-brand-title" style="color:var(--ct-navy);">CARGO<span>TRACE</span></span>
                <span class="ct-brand-sub" style="color:var(--ct-text-muted);">{{ __('maritime.brand_subtitle') }}</span>
            </span>
        </div>

        <section class="ct-error-card">
            <div class="ct-error-visual">
                <span class="ct-error-code">{{ $code }}</span>
                <img src="{{ asset($mascot) }}" alt="JEK CargoTrace {{ $code }}" class="ct-error-mascot">
            </div>

            <div class="ct-error-copy">
                <span class="ct-m-eyebrow">HTTP {{ $code }} &middot; {{ __('maritime.brand_subtitle') }}</span>
                <h1>{{ $title }}</h1>
                <p>{{ $message }}</p>

                <div class="ct-m-actions" style="margin-top:18px;">
                    @auth
                        <a href="{{ route('dashboard') }}" class="ct-btn ct-btn-primary">
                            <x-ui.icon name="dashboard" :size="15" />
                            <span>{{ __('maritime.errors.back_dashboard') }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="ct-btn ct-btn-primary">
                            <x-ui.icon name="anchor" :size="15" />
                            <span>{{ __('maritime.errors.back_login') }}</span>
                        </a>
                    @endauth
                    <a href="javascript:history.back()" class="ct-btn ct-btn-outline ct-btn-sm">
                        &larr; {{ __('app.back') }}
                    </a>
                </div>
            </div>
        </section>

        <footer class="ct-error-footer">
            <span>{{ __('maritime.ui.footer_accurate') }}</span>
            <span>&middot;</span>
            <span>{{ __('maritime.ui.footer_efficient') }}</span>
            <span>&middot;</span>
            <span>{{ __('maritime.ui.footer_connected') }}</span>
        </footer>
    </main>
</body>
</html>
