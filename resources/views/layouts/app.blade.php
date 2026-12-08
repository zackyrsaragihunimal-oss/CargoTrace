<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.dashboard')) | {{ __('maritime.brand_subtitle') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    data-notification-user="{{ auth()->id() }}"
    data-notification-locale="{{ app()->getLocale() }}"
    data-notification-unread-count="{{ __('notifications.javascript.unread_count') }}"
    data-notification-unread="{{ __('notifications.javascript.unread') }}"
    data-notification-view-shipment="{{ __('notifications.javascript.view_shipment') }}"
    data-notification-mark-read="{{ __('notifications.javascript.mark_read') }}"
    data-notification-new-notification="{{ __('notifications.javascript.new_notification') }}"
    data-notification-shipment="{{ __('notifications.shipment') }}"
>
@php
    $currentUser = auth()->user();
    $unreadNotificationCount = $currentUser->notifications()->whereNull('read_at')->count();
    $initials = collect(explode(' ', trim((string) $currentUser->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="app-layout">
    <div class="ct-sidebar-backdrop" id="sidebarBackdrop"></div>

    <aside class="sidebar" id="appSidebar" aria-label="{{ __('app.main_menu') }}">
        <a href="{{ route('dashboard') }}" class="ct-sidebar-brand">
            <span class="ct-brand-mark"><x-ui.icon name="anchor" /></span>
            <span class="ct-brand-text">
                <span class="ct-brand-title">CARGO<span>TRACE</span></span>
                <span class="ct-brand-sub">{{ __('maritime.brand_subtitle') }}</span>
            </span>
        </a>

        <div class="menu-label">{{ __('app.main_menu') }}</div>
        <nav class="menu" aria-label="{{ __('app.main_menu') }}">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <x-ui.icon name="dashboard" />
                <span class="ct-nav-label">{{ __('app.dashboard') }}</span>
            </a>

            <a href="{{ route('shipments.index') }}" class="{{ (request()->routeIs('shipments.*') && !request()->routeIs('shipments.create')) ? 'active' : '' }}">
                <x-ui.icon name="shipments" />
                <span class="ct-nav-label">{{ __('app.shipments') }}</span>
            </a>

            @if ($currentUser->isAdmin() || $currentUser->isOperator())
                <a href="{{ route('shipments.create') }}" class="{{ request()->routeIs('shipments.create') ? 'active' : '' }}">
                    <x-ui.icon name="plus" />
                    <span class="ct-nav-label">{{ __('app.create_shipment') }}</span>
                </a>
            @endif

            <a href="{{ route('exceptions.index') }}" class="{{ request()->routeIs('exceptions.*') ? 'active' : '' }}">
                <x-ui.icon name="alert" />
                <span class="ct-nav-label">{{ __('app.exceptions') }}</span>
            </a>

            <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <x-ui.icon name="bell" />
                <span class="ct-nav-label">{{ __('app.notifications') }}</span>
                <span
                    class="ct-nav-badge"
                    data-notification-count
                    @if ($unreadNotificationCount === 0) hidden @endif
                    style="display:{{ $unreadNotificationCount > 0 ? 'inline-flex' : 'none' }};"
                >{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
            </a>
        </nav>

        <div class="menu-label">{{ __('maritime.menu.master_group') }}</div>
        <nav class="menu" aria-label="{{ __('maritime.menu.master_group') }}">
            <a href="{{ route('voyages.index') }}" class="{{ request()->routeIs('voyages.*') ? 'active' : '' }}">
                <x-ui.icon name="voyage" />
                <span class="ct-nav-label">{{ __('maritime.menu.voyages') }}</span>
            </a>
            <a href="{{ route('vessels.index') }}" class="{{ request()->routeIs('vessels.*') ? 'active' : '' }}">
                <x-ui.icon name="vessel" />
                <span class="ct-nav-label">{{ __('maritime.menu.vessels') }}</span>
            </a>
            <a href="{{ route('ports.index') }}" class="{{ request()->routeIs('ports.*') ? 'active' : '' }}">
                <x-ui.icon name="anchor" />
                <span class="ct-nav-label">{{ __('maritime.menu.ports') }}</span>
            </a>
            <a href="{{ route('containers.index') }}" class="{{ request()->routeIs('containers.*') ? 'active' : '' }}">
                <x-ui.icon name="container" />
                <span class="ct-nav-label">{{ __('maritime.menu.containers') }}</span>
            </a>
            <a href="{{ route('manifests.index') }}" class="{{ request()->routeIs('manifests.*') ? 'active' : '' }}">
                <x-ui.icon name="manifest" />
                <span class="ct-nav-label">{{ __('maritime.menu.manifests') }}</span>
            </a>
            <a href="{{ route('maritime-news.index') }}" class="{{ request()->routeIs('maritime-news.*') ? 'active' : '' }}">
                <x-ui.icon name="news" />
                <span class="ct-nav-label">{{ __('maritime.menu.news') }}</span>
            </a>
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <x-ui.icon name="reports" />
                <span class="ct-nav-label">{{ __('maritime.menu.reports') }}</span>
            </a>
            <a href="{{ route('settings.index') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">
                <x-ui.icon name="settings" />
                <span class="ct-nav-label">{{ __('maritime.menu.settings') }}</span>
            </a>
        </nav>

        @if ($currentUser->isAdmin())
            <div class="menu-label">{{ __('maritime.menu.admin_group') }}</div>
            <nav class="menu" aria-label="{{ __('maritime.menu.admin_group') }}">
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <x-ui.icon name="users" />
                    <span class="ct-nav-label">{{ __('maritime.menu.users') }}</span>
                </a>
            </nav>
        @endif

        <div class="sidebar-bottom">
            <div class="ct-sidebar-user">
                <div class="ct-sidebar-avatar" aria-hidden="true">{{ $initials ?: 'CT' }}</div>
                <div class="ct-sidebar-user-meta">
                    <strong>{{ $currentUser->name }}</strong>
                    <span>{{ __('app.roles.' . $currentUser->role) }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout">
                    <x-ui.icon name="logout" />
                    <span>{{ __('app.sign_out') }}</span>
                </button>
            </form>

            <svg class="ct-sidebar-wave" viewBox="0 0 252 32" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 18 Q 42 4 84 16 T 168 15 T 252 10 L 252 32 L 0 32 Z" fill="#13A6B8" fill-opacity="0.35" />
                <path d="M0 24 Q 64 12 126 22 T 252 19 L 252 32 L 0 32 Z" fill="#15966B" fill-opacity="0.38" />
            </svg>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="ct-topbar-left">
                <button
                    type="button"
                    class="sidebar-toggle"
                    id="sidebarToggle"
                    aria-label="{{ __('app.toggle_sidebar') }}"
                    aria-controls="appSidebar"
                    aria-expanded="true"
                    title="{{ __('app.toggle_sidebar') }}"
                    data-show-label="{{ __('app.show_sidebar') }}"
                    data-hide-label="{{ __('app.hide_sidebar') }}"
                >
                    <x-ui.icon name="menu" />
                </button>

                <div class="topbar-title">
                    <h2>@yield('header', __('app.dashboard'))</h2>
                </div>

                <form action="{{ route('shipments.index') }}" method="GET" class="ct-topbar-search" role="search">
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="{{ __('maritime.ui.topbar_search_placeholder') }}"
                        aria-label="{{ __('app.search') }}"
                    >
                </form>
            </div>

            <div class="ct-topbar-right">
                <a href="{{ route('notifications.index') }}" class="ct-topbar-bell" aria-label="{{ __('app.notifications') }}" title="{{ __('app.notifications') }}">
                    <x-ui.icon name="bell" :size="16" />
                    @if ($unreadNotificationCount > 0)
                        <span class="ct-topbar-bell-dot">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                    @endif
                </a>

                <div class="language-switch" role="group" aria-label="{{ __('app.language') }}">
                    @foreach (['id' => 'ID', 'en' => 'EN'] as $locale => $label)
                        <form method="POST" action="{{ route('language.update') }}" style="margin:0;">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $locale }}">
                            <button
                                type="submit"
                                class="{{ app()->getLocale() === $locale ? 'is-active' : '' }}"
                                aria-label="{{ $locale === 'id' ? __('app.indonesian') : __('app.english') }}"
                                @if (app()->getLocale() === $locale) aria-current="true" @endif
                            >{{ $label }}</button>
                        </form>
                    @endforeach
                </div>

                <div class="user-info">
                    <div class="ct-user-text">
                        <strong>{{ $currentUser->name }}</strong>
                        <span class="ct-role-chip">{{ __('app.roles.' . $currentUser->role) }}</span>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            @yield('content')
        </main>

        <footer class="app-footer">
            <span>&copy; {{ date('Y') }} {{ __('app.footer') }} &middot; {{ __('maritime.ui.footer_accurate') }}</span>
            <span>{{ __('maritime.ui.footer_efficient') }} &middot; <strong>{{ __('maritime.ui.footer_connected') }}</strong></span>
        </footer>
    </div>
</div>

<x-ui.confirm-modal />

<div class="ct-toast" data-notification-toast role="status" aria-live="polite" style="display:none;">
    <strong data-notification-toast-title style="display:block; margin-bottom:4px; font-size:13px;"></strong>
    <span data-notification-toast-message style="font-size:12px; line-height:1.5; color:var(--ct-text-muted);"></span>
</div>
</body>
</html>
