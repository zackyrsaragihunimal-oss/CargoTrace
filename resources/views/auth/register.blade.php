@extends('layouts.guest')

@section('title', __('auth.register_title'))

@section('content')
<div class="ct-auth-card">
    <div class="ct-auth-header">
        <h1>{{ __('auth.register_title') }}</h1>
        <p>{{ __('auth.register_description') }}</p>
    </div>

    <x-ui.flash-alerts />

    <form method="POST" action="{{ route('register.store') }}" class="ct-auth-form">
        @csrf

        <div class="ct-field">
            <label for="name">{{ __('auth.full_name') }}</label>
            <input
                type="text"
                id="name"
                name="name"
                class="ct-input"
                value="{{ old('name') }}"
                placeholder="{{ __('auth.name_placeholder') }}"
                autocomplete="name"
                maxlength="150"
                required
                autofocus
            >
            @error('name')
                <span class="ct-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="ct-field">
            <label for="email">{{ __('auth.email') }}</label>
            <input
                type="email"
                id="email"
                name="email"
                class="ct-input"
                value="{{ old('email') }}"
                placeholder="{{ __('auth.email_placeholder') }}"
                autocomplete="email"
                required
            >
            @error('email')
                <span class="ct-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="ct-field">
            <label for="phone">{{ __('auth.phone') }}</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                class="ct-input"
                value="{{ old('phone') }}"
                placeholder="{{ __('auth.phone_placeholder') }}"
                autocomplete="tel"
                maxlength="25"
            >
            @error('phone')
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
                    autocomplete="new-password"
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

        <div class="ct-field">
            <label for="password_confirmation">{{ __('auth.password_confirmation') }}</label>
            <div class="ct-password-wrap">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="ct-input"
                    placeholder="{{ __('auth.password_confirmation_placeholder') }}"
                    autocomplete="new-password"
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
        </div>

        <button type="submit" class="ct-btn ct-btn-primary ct-btn-block">
            {{ __('auth.register_button') }}
        </button>
    </form>

    <div class="ct-auth-footer">
        {{ __('auth.have_account') }}
        <a href="{{ route('login') }}">{{ __('auth.login_link') }}</a>
    </div>
</div>
@endsection
