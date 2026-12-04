@extends('layouts.guest')

@section('title', __('auth.forgot_password_title'))

@section('content')
<div class="ct-auth-card">
    <div class="ct-auth-header">
        <h1>{{ __('auth.forgot_password_title') }}</h1>
        <p>{{ __('auth.forgot_password_description') }}</p>
    </div>

    <x-ui.flash-alerts />

    <form method="POST" action="{{ route('password.email') }}" class="ct-auth-form">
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
                autocomplete="email"
                required
                autofocus
            >
            @error('email')
                <span class="ct-field-error">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="ct-btn ct-btn-primary ct-btn-block">
            {{ __('auth.send_reset_link') }}
        </button>
    </form>

    <div class="ct-auth-footer">
        <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
    </div>
</div>
@endsection
