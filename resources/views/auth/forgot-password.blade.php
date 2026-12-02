@extends('layouts.guest')

@section('title', __('auth.forgot_password_title'))

@section('content')

<div class="auth-card">
    <div class="auth-heading">
        <h1>{{ __('auth.forgot_password_title') }}</h1>
        <p>{{ __('auth.forgot_password_description') }}</p>
    </div>

    @if (session('status'))
        <div style="padding:13px 15px; margin-bottom:18px; border:1px solid #C9E3D3; border-radius:11px; background:#E8F3EC; color:#1D6245; font-size:12px; line-height:1.6;">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert-error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="form-group">
            <label for="email">{{ __('auth.email') }}</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="{{ old('email') }}"
                placeholder="{{ __('auth.email_placeholder') }}"
                autocomplete="email"
                required
                autofocus
            >
            @error('email')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn-primary">
            {{ __('auth.send_reset_link') }}
        </button>
    </form>

    <div class="auth-footer">
        <a href="{{ route('login') }}">{{ __('auth.back_to_login') }}</a>
    </div>
</div>

@endsection
