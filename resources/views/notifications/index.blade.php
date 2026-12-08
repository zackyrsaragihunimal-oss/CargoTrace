@extends('layouts.app')

@section('title', __('notifications.page_title'))
@section('header', __('notifications.page_title'))

@section('content')
<div class="ct-m-page" style="max-width:1100px;">
    <x-ui.page-header
        :eyebrow="__('app.notifications')"
        :title="__('notifications.your_notifications')"
        :subtitle="__('notifications.page_description')"
        icon="bell"
    >
        <x-slot:actions>
            <span class="ct-pill ct-pill-navy" data-notification-unread-label>
                {{ __('notifications.unread_count', ['count' => $unreadCount]) }}
            </span>

            <form
                data-notification-mark-all-form
                method="POST"
                action="{{ route('notifications.read-all') }}"
                @if ($unreadCount <= 0) hidden @endif
            >
                @csrf
                @method('PATCH')
                <button type="submit" class="ct-btn ct-btn-primary ct-btn-sm">
                    {{ __('notifications.mark_all_read') }}
                </button>
            </form>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section
        class="ct-m-card"
        data-notification-history-list
        data-shipment-url-template="{{ route('shipments.show', ['shipment' => '__SHIPMENT_ID__']) }}"
        data-notification-read-url-template="{{ route('notifications.read', ['notification' => '__NOTIFICATION_ID__']) }}"
    >
        @if ($notifications->isEmpty())
            <div class="notification-empty">
                <x-ui.empty-state
                    :title="__('notifications.empty_title')"
                    :description="__('notifications.empty_description')"
                />
            </div>
        @else
            <div class="notification-list">
                @foreach ($notifications as $notification)
                    <div class="notification-item {{ $notification->read_at ? '' : 'unread' }}" data-notification-id="{{ $notification->id }}">
                        <div class="notification-main">
                            <div class="notification-title">{{ $notification->title }}</div>
                            <div class="notification-message">{{ $notification->message }}</div>

                            <div class="notification-meta">
                                <span class="ct-tabular">{{ $notification->created_at->format('d M Y, H:i') }}</span>

                                @if ($notification->shipment)
                                    <span>
                                        {{ __('notifications.shipment') }}
                                        {{ $notification->shipment->shipment_number }}
                                    </span>
                                @endif

                                @if ($notification->read_at)
                                    <span class="notification-status notification-read">{{ __('notifications.read') }}</span>
                                @else
                                    <span class="notification-status notification-unread">{{ __('notifications.unread') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="notification-item-actions">
                            @if ($notification->shipment)
                                <a href="{{ route('shipments.show', $notification->shipment->id) }}" class="notification-btn notification-btn-secondary">
                                    {{ __('notifications.view_shipment') }}
                                </a>
                            @endif

                            @if (!$notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="notification-btn">{{ __('notifications.mark_read') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="notification-pagination ct-pagination">
            {{ $notifications->links() }}
        </div>
    </section>
</div>
@endsection
