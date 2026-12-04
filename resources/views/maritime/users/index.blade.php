@extends('layouts.app')

@section('title', __('maritime.users.title'))
@section('header', __('maritime.users.title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.menu.admin_group') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.users.title') }}</h1>
            <p class="ct-m-subtitle">{{ __('maritime.users.subtitle') }}</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="ct-btn ct-btn-primary">+ {{ __('maritime.users.create_user') }}</a>
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="ct-alert ct-alert-error">{{ $errors->first() }}</div>
    @endif

    <div class="ct-m-card">
        <form method="GET" action="{{ route('admin.users.index') }}" class="ct-m-filter-bar">
            <input type="text" name="search" class="ct-input" style="flex:1; min-width:220px;"
                   placeholder="{{ __('maritime.users.search_placeholder') }}" value="{{ $filters['search'] ?? '' }}">

            <select name="role" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.users.role') }}</option>
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ __('app.roles.' . $role) }}</option>
                @endforeach
            </select>

            <select name="status" class="ct-select">
                <option value="">{{ __('maritime.common.all') }} {{ __('maritime.common.status') }}</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('maritime.common.active') }}</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('maritime.common.inactive') }}</option>
            </select>

            <button type="submit" class="ct-btn ct-btn-navy">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['role']) || !empty($filters['status']))
                <a href="{{ route('admin.users.index') }}" class="ct-btn ct-btn-outline">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        <div class="ct-m-table-wrap">
            <table class="ct-m-table">
                <thead>
                    <tr>
                        <th>{{ __('maritime.users.name') }}</th>
                        <th>{{ __('maritime.users.email') }}</th>
                        <th>{{ __('maritime.users.role') }}</th>
                        <th>{{ __('maritime.common.status') }}</th>
                        <th>{{ __('app.shipments') }}</th>
                        <th>{{ __('maritime.common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr>
                            <td>
                                <strong>{{ $u->name }}</strong>
                                <div style="font-size:11px; color:var(--ct-text-muted);">{{ $u->phone ?? '-' }} &middot; {{ strtoupper($u->preferred_language ?? 'id') }}</div>
                            </td>
                            <td>{{ $u->email }}</td>
                            <td><span class="ct-pill ct-pill-navy">{{ __('app.roles.' . $u->role) }}</span></td>
                            <td>
                                <span class="ct-pill {{ $u->is_active ? '' : 'ct-pill-red' }}">
                                    {{ $u->is_active ? __('maritime.common.active') : __('maritime.common.inactive') }}
                                </span>
                            </td>
                            <td>{{ $u->role === 'operator' ? $u->operator_shipments_count : $u->shipments_count }}</td>
                            <td>
                                <div class="ct-m-actions">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="ct-btn ct-btn-sm ct-btn-outline">{{ __('maritime.common.edit') }}</a>
                                    @if ((int) auth()->id() !== (int) $u->id)
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="ct-btn ct-btn-sm {{ $u->is_active ? 'ct-btn-danger' : 'ct-btn-primary' }}">
                                                {{ $u->is_active ? __('maritime.users.deactivate') : __('maritime.users.activate') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="ct-m-empty">{{ __('maritime.common.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ct-pagination">{{ $users->links() }}</div>
    </div>
</div>
@endsection
