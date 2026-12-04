<x-ui.flash-alerts />

<div class="ct-m-form-grid">
    <div class="ct-field">
        <label for="name">{{ __('maritime.users.name') }} *</label>
        <input id="name" name="name" type="text" class="ct-input" required value="{{ old('name', $targetUser->name ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="email">{{ __('maritime.users.email') }} *</label>
        <input id="email" name="email" type="email" class="ct-input" required value="{{ old('email', $targetUser->email ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="phone">{{ __('maritime.users.phone') }}</label>
        <input id="phone" name="phone" type="text" class="ct-input" value="{{ old('phone', $targetUser->phone ?? '') }}">
    </div>

    <div class="ct-field">
        <label for="role">{{ __('maritime.users.role') }} *</label>
        <select id="role" name="role" class="ct-select" required>
            @foreach ($roles as $role)
                <option value="{{ $role }}" @selected(old('role', $targetUser->role ?? 'customer') === $role)>{{ __('app.roles.' . $role) }}</option>
            @endforeach
        </select>
    </div>

    <div class="ct-field">
        <label for="preferred_language">{{ __('maritime.users.preferred_language') }} *</label>
        <select id="preferred_language" name="preferred_language" class="ct-select" required>
            <option value="id" @selected(old('preferred_language', $targetUser->preferred_language ?? 'id') === 'id')>Bahasa Indonesia (ID)</option>
            <option value="en" @selected(old('preferred_language', $targetUser->preferred_language ?? 'id') === 'en')>English (EN)</option>
        </select>
    </div>

    <div class="ct-field" style="display:flex; align-items:center; padding-top:24px;">
        <label class="ct-remember">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $targetUser->is_active ?? true))>
            <span>{{ __('maritime.users.is_active') }}</span>
        </label>
    </div>

    <div class="ct-field">
        <label for="password">{{ __('maritime.users.password') }} {{ isset($targetUser) ? '' : '*' }}</label>
        <div class="ct-password-wrap">
            <input id="password" name="password" type="password" class="ct-input" {{ isset($targetUser) ? '' : 'required' }}>
            <button type="button" class="ct-password-toggle" data-password-toggle aria-label="{{ __('maritime.ui.toggle_password') }}" aria-pressed="false">
                <x-ui.icon name="eye" />
            </button>
        </div>
        @if (isset($targetUser))
            <span class="ct-field-hint">{{ __('maritime.users.password_leave_blank') }}</span>
        @endif
    </div>

    <div class="ct-field">
        <label for="password_confirmation">{{ __('maritime.users.password_confirmation') }} {{ isset($targetUser) ? '' : '*' }}</label>
        <div class="ct-password-wrap">
            <input id="password_confirmation" name="password_confirmation" type="password" class="ct-input" {{ isset($targetUser) ? '' : 'required' }}>
            <button type="button" class="ct-password-toggle" data-password-toggle aria-label="{{ __('maritime.ui.toggle_password') }}" aria-pressed="false">
                <x-ui.icon name="eye" />
            </button>
        </div>
    </div>
</div>
