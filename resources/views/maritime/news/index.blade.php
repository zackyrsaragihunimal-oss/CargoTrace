@extends('layouts.app')

@section('title', __('maritime.news.title'))
@section('header', __('maritime.news.title'))

@section('content')
<div class="ct-m-page">
    <x-ui.page-header
        :eyebrow="__('maritime.brand_subtitle')"
        :title="__('maritime.news.title')"
        :subtitle="__('maritime.news.subtitle')"
    >
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <x-slot:actions>
                <form method="POST" action="{{ route('maritime-news.sync') }}">
                    @csrf
                    <button type="submit" class="ct-btn ct-btn-primary">
                        <x-ui.icon name="news" />
                        <span>{{ __('maritime.news.sync_button') }}</span>
                    </button>
                </form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <x-ui.flash-alerts />

    <section class="ct-m-card">
        <form method="GET" action="{{ route('maritime-news.index') }}" class="ct-m-filter-bar" style="margin-bottom:0;">
            <select name="port_id" class="ct-select">
                <option value="">{{ __('maritime.news.all_ports') }}</option>
                @foreach ($ports as $p)
                    <option value="{{ $p->id }}" @selected((int) ($filters['port_id'] ?? 0) === (int) $p->id)>
                        {{ $p->city }} — {{ $p->name }}
                    </option>
                @endforeach
            </select>

            <select name="category" class="ct-select">
                <option value="">{{ __('maritime.news.all_categories') }}</option>
                @foreach (['SHIPPING_LANE', 'PORT_OPERATIONS', 'MARITIME_WEATHER', 'CUSTOMS_TRADE', 'GENERAL'] as $cat)
                    <option value="{{ $cat }}" @selected(($filters['category'] ?? '') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>

            <button type="submit" class="ct-btn ct-btn-navy ct-btn-sm">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['port_id']) || !empty($filters['category']))
                <a href="{{ route('maritime-news.index') }}" class="ct-btn ct-btn-outline ct-btn-sm">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>
    </section>

    <x-maritime.news-live-feed
        :news="$newsItems"
        :feed-health="$feedHealth ?? null"
        :port-id="$filters['port_id'] ?? null"
        :filter-category="$filters['category'] ?? null"
        :can-sync="false"
        :show-view-all="false"
        :max-items="12"
        subtitle=""
    />

    @if ($newsItems->hasPages())
        <div class="ct-pagination">{{ $newsItems->links() }}</div>
    @endif
</div>
@endsection
