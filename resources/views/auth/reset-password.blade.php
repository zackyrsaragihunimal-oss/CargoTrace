@extends('layouts.guest')

@section('title', __('auth.reset_password_title'))

@section('content')
<div class="ct-auth-card">
    <div class="ct-auth-header">
        <h1>{{ __('auth.reset_password_title') }}</h1>
        <p>{{ __('auth.reset_password_description') }}</p>
    </div>

    <x-ui.flash-alerts />

    <form method="POST" action="{{ route('password.store') }}" class="ct-auth-form">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="ct-field">
            <label for="email">{{ __('auth.email') }}</label>
            <input
                type="email"
                id="email"
                name="email"
                class="ct-input"
                value="{{ old('email', $request->email) }}"
                placeholder="{{ __('auth.email_placeholder') }}"
                autocomplete="email"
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
            {{ __('auth.reset_password_button') }}
        </button>
    </form>

    <div class="ct-auth-footer">
        <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
    </div>
</div>
@endsection
