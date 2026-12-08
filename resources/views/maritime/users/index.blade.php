@extends('layouts.app')

@section('title', __('maritime.users.title'))
@section('header', __('maritime.users.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.menu.admin_group')"
        :title="__('maritime.users.title')"
        :subtitle="__('maritime.users.subtitle')"
    >
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="ct-btn ct-btn-primary">
                <x-ui.icon name="plus" />
                <span>{{ __('maritime.users.create_user') }}</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('admin.users.index') }}" class="ct-m-filter-bar">
            <div style="flex:1; min-width:220px;">
                <input
                    type="text"
                    name="search"
                    class="ct-input"
                    placeholder="{{ __('maritime.users.search_placeholder') }}"
                    value="{{ $filters['search'] ?? '' }}"
                >
            </div>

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

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['search']) || !empty($filters['role']) || !empty($filters['status']))
                <a href="{{ route('admin.users.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($users->isEmpty())
            <x-ui.empty-state :title="__('maritime.common.empty')" />
        @else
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
                        @foreach ($users as $u)
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                                        <strong>{{ $u->name }}</strong>
                                        @if ($u->isDemoAccount())
                                            <span class="ct-data-tag ct-data-tag-demo">{{ __('maritime.common.demo_data') }}</span>
                                        @endif
                                    </div>
                                    <span class="ct-subcell">{{ $u->phone ?? '-' }} &middot; {{ strtoupper($u->preferred_language ?? 'id') }}</span>
                                </td>
                                <td>{{ $u->email }}</td>
                                <td><x-ui.status-badge tone="navy" :label="__('app.roles.' . $u->role)" /></td>
                                <td>
                                    <x-ui.status-badge
                                        :status="$u->is_active ? 'ACTIVE' : 'INACTIVE'"
                                        :label="$u->is_active ? __('maritime.common.active') : __('maritime.common.inactive')"
                                    />
                                </td>
                                <td class="ct-tabular">{{ $u->role === 'operator' ? $u->operator_shipments_count : $u->shipments_count }}</td>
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
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="ct-pagination">{{ $users->links() }}</div>
    </section>
</div>
@endsection
