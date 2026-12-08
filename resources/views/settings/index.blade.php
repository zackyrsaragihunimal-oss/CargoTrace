@extends('layouts.app')

@section('title', __('maritime.settings.title'))
@section('header', __('maritime.settings.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.settings.eyebrow')"
        :title="__('maritime.settings.title')"
        :subtitle="__('maritime.settings.subtitle')"
    />

    <x-ui.flash-alerts />

    <section class="ct-m-grid-2">
        <article class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('maritime.settings.profile_title') }}</h3>
                    <p>{{ __('maritime.settings.profile_subtitle') }}</p>
                </div>
                <span class="ct-pill ct-pill-navy">{{ __('app.roles.' . $user->role) }}</span>
            </div>

            <form method="POST" action="{{ route('settings.profile.update') }}" class="ct-m-form">
                @csrf
                @method('PUT')

                <div class="ct-field">
                    <label for="settings-name">{{ __('maritime.settings.name') }}</label>
                    <input
                        id="settings-name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        class="ct-input"
                        required
                    >
                    @error('name')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="settings-email">{{ __('maritime.settings.email') }}</label>
                    <input
                        id="settings-email"
                        type="email"
                        value="{{ $user->email }}"
                        class="ct-input"
                        disabled
                    >
                </div>

                <div class="ct-field">
                    <label for="settings-phone">{{ __('maritime.settings.phone') }}</label>
                    <input
                        id="settings-phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone', $user->phone) }}"
                        class="ct-input"
                        placeholder="+62..."
                    >
                    @error('phone')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="settings-lang">{{ __('maritime.settings.preferred_language') }}</label>
                    <select id="settings-lang" name="preferred_language" class="ct-select">
                        <option value="id" @selected(old('preferred_language', $user->preferred_language ?? app()->getLocale()) === 'id')>
                            {{ __('app.indonesian') }} (ID)
                        </option>
                        <option value="en" @selected(old('preferred_language', $user->preferred_language ?? app()->getLocale()) === 'en')>
                            {{ __('app.english') }} (EN)
                        </option>
                    </select>
                    @error('preferred_language')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-m-actions" style="margin-top:8px;">
                    <button type="submit" class="ct-btn ct-btn-primary">
                        {{ __('maritime.settings.save_profile') }}
                    </button>
                </div>
            </form>
        </article>

        <article class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('maritime.settings.password_title') }}</h3>
                    <p>{{ __('maritime.settings.password_subtitle') }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.password.update') }}" class="ct-m-form">
                @csrf
                @method('PUT')

                <div class="ct-field">
                    <label for="settings-current-password">{{ __('maritime.settings.current_password') }}</label>
                    <input
                        id="settings-current-password"
                        type="password"
                        name="current_password"
                        class="ct-input"
                        required
                        autocomplete="current-password"
                    >
                    @error('current_password')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="settings-new-password">{{ __('maritime.settings.new_password') }}</label>
                    <input
                        id="settings-new-password"
                        type="password"
                        name="password"
                        class="ct-input"
                        required
                        autocomplete="new-password"
                    >
                    @error('password')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-field">
                    <label for="settings-confirm-password">{{ __('maritime.settings.confirm_password') }}</label>
                    <input
                        id="settings-confirm-password"
                        type="password"
                        name="password_confirmation"
                        class="ct-input"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <div class="ct-m-actions" style="margin-top:8px;">
                    <button type="submit" class="ct-btn ct-btn-navy">
                        {{ __('maritime.settings.save_password') }}
                    </button>
                </div>
            </form>
        </article>
    </section>

    @if ($user->isAdmin())
        <section class="ct-m-card">
            <div class="ct-m-card-header">
                <div>
                    <h3>{{ __('maritime.settings.system_title') }}</h3>
                    <p>{{ __('maritime.settings.system_subtitle') }}</p>
                </div>
                <span class="ct-pill ct-pill-teal">{{ __('maritime.menu.admin_group') }}</span>
            </div>

            <form method="POST" action="{{ route('settings.system.update') }}" class="ct-m-form">
                @csrf
                @method('PUT')

                <div class="ct-m-grid-2">
                    <div class="ct-field">
                        <label for="settings-delay-threshold">{{ __('maritime.settings.delay_threshold_label') }}</label>
                        <input
                            id="settings-delay-threshold"
                            type="number"
                            name="departure_delay_threshold_minutes"
                            min="5"
                            max="1440"
                            value="{{ old('departure_delay_threshold_minutes', $systemSettings['departure_delay_threshold_minutes']) }}"
                            class="ct-input"
                            required
                        >
                        <small style="color:var(--ct-text-muted);">{{ __('maritime.settings.delay_threshold_help') }}</small>
                        @error('departure_delay_threshold_minutes')
                            <span class="ct-field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="ct-field">
                        <label for="settings-news-limit">{{ __('maritime.settings.news_limit_label') }}</label>
                        <input
                            id="settings-news-limit"
                            type="number"
                            name="maritime_news_limit"
                            min="3"
                            max="50"
                            value="{{ old('maritime_news_limit', $systemSettings['maritime_news_limit']) }}"
                            class="ct-input"
                            required
                        >
                        @error('maritime_news_limit')
                            <span class="ct-field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="ct-field">
                    <label for="settings-ais-note">{{ __('maritime.settings.ais_corridor_note_label') }}</label>
                    <input
                        id="settings-ais-note"
                        type="text"
                        name="ais_corridor_note"
                        maxlength="240"
                        value="{{ old('ais_corridor_note', $systemSettings['ais_corridor_note']) }}"
                        class="ct-input"
                    >
                    @error('ais_corridor_note')
                        <span class="ct-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ct-m-actions" style="margin-top:8px;">
                    <button type="submit" class="ct-btn ct-btn-primary">
                        {{ __('maritime.settings.save_system') }}
                    </button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
