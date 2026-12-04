@extends('layouts.guest')

@section('title', __('auth.login_title'))

@section('content')
<div class="ct-auth-card">
    <div class="ct-auth-header">
        <h1>{{ __('auth.login_title') }}</h1>
        <p>{{ __('auth.login_description') }}</p>
    </div>

    <x-ui.flash-alerts />

    <form method="POST" action="{{ route('login.store') }}" class="ct-auth-form">
        @csrf

        <div class="ct-field">
            <label for="email">{{ __('auth.email') }}</label>
            <input
                type="email"
                id="email"
                name="email"
                class="ct-input"
                value="{{ old('email') }}"
                placeholder="{{ __('auth.email_placeholder') }}"
                autocomplete="username"
                required
                autofocus
            >
            @error('email')
                <span class="ct-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="ct-field">
            <label for="password">{{ __('auth.password') }}</label>
            <div class="ct-password-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="ct-input"
                    placeholder="{{ __('auth.password_placeholder') }}"
                    autocomplete="current-password"
                    required
                >
                <button
                    type="button"
                    class="ct-password-toggle"
                    data-password-toggle
                    aria-label="{{ __('maritime.ui.toggle_password') }}"
                    aria-pressed="false"
                >
                    <x-ui.icon name="eye" />
                </button>
            </div>
            @error('password')
                <span class="ct-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="ct-auth-row">
            <label class="ct-remember">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>{{ __('auth.remember_me') }}</span>
            </label>
            <a href="{{ route('password.request') }}" class="ct-auth-link">
                {{ __('auth.forgot_password') }}
            </a>
        </div>

        <button type="submit" class="ct-btn ct-btn-primary ct-btn-block">
            {{ __('auth.login_button') }}
        </button>
    </form>

    <div class="ct-auth-footer">
        {{ __('auth.no_account') }}
        <a href="{{ route('register') }}">{{ __('auth.register_link') }}</a>
    </div>
</div>
@endsection
