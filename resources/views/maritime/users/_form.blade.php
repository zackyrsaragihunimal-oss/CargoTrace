@if ($errors->any())
    <div class="ct-alert ct-alert-error">
        <ul style="margin:0; padding-left:18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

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
        <label style="display:inline-flex; gap:8px; align-items:center; margin:0;">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $targetUser->is_active ?? true))>
            {{ __('maritime.users.is_active') }}
        </label>
    </div>

    <div class="ct-field">
        <label for="password">{{ __('maritime.users.password') }} {{ isset($targetUser) ? '' : '*' }}</label>
        <input id="password" name="password" type="password" class="ct-input" {{ isset($targetUser) ? '' : 'required' }}>
        @if (isset($targetUser))
            <small style="color:var(--ct-text-muted); font-size:11px;">{{ __('maritime.users.password_leave_blank') }}</small>
        @endif
    </div>

    <div class="ct-field">
        <label for="password_confirmation">{{ __('maritime.users.password_confirmation') }} {{ isset($targetUser) ? '' : '*' }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="ct-input" {{ isset($targetUser) ? '' : 'required' }}>
    </div>
</div>
