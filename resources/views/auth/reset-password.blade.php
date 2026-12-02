@extends('layouts.guest')

@section('title', __('auth.reset_password_title'))

@section('content')

<div class="auth-card">
    <div class="auth-heading">
        <h1>{{ __('auth.reset_password_title') }}</h1>
        <p>{{ __('auth.reset_password_description') }}</p>
    </div>

    @if ($errors->any())
        <div class="alert-error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="form-group">
            <label for="email">{{ __('auth.email') }}</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="{{ old('email', $request->email) }}"
                placeholder="{{ __('auth.email_placeholder') }}"
                autocomplete="email"
                required
                autofocus
            >
            @error('email')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password">{{ __('auth.password') }}</label>
            <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                placeholder="{{ __('auth.password_placeholder') }}"
                autocomplete="new-password"
                required
            >
            @error('password')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">{{ __('auth.password_confirmation') }}</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                class="form-control"
                placeholder="{{ __('auth.password_confirmation_placeholder') }}"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit" class="btn-primary">
            {{ __('auth.reset_password_button') }}
        </button>
    </form>

    <div class="auth-footer">
        <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
    </div>
</div>

@endsection
