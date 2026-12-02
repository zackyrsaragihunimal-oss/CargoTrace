@extends('layouts.guest')

@section('title', __('auth.login_title'))

@section('content')

<div class="auth-card">

    <div class="auth-heading">
        <h1>{{ __('auth.login_title') }}</h1>
        <p>{{ __('auth.login_description') }}</p>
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

    <form method="POST" action="{{ route('login.store') }}">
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
                autocomplete="username"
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
                autocomplete="current-password"
                required
            >
            @error('password')
                <div class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
            <label class="remember" style="margin-bottom:0;">
                <input type="checkbox" name="remember" value="1">
                {{ __('auth.remember_me') }}
            </label>
            <a href="{{ route('password.request') }}" style="color:#287A57; font-size:12px; font-weight:700; text-decoration:none;">
                {{ __('auth.forgot_password') }}
            </a>
        </div>

        <button type="submit" class="btn-primary">
            {{ __('auth.login_button') }}
        </button>
    </form>

    <div class="auth-footer">
        {{ __('auth.no_account') }}
        <a href="{{ route('register') }}">{{ __('auth.register_link') }}</a>
    </div>

</div>

@endsection