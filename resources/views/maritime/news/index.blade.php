@extends('layouts.app')

@section('title', __('maritime.news.title'))
@section('header', __('maritime.news.title'))

@section('content')
<div class="ct-m-page">
    <div class="ct-m-header">
        <div>
            <span class="ct-m-eyebrow">{{ __('maritime.brand_subtitle') }}</span>
            <h1 class="ct-m-title">{{ __('maritime.news.title') }}</h1>
            <p class="ct-m-subtitle">{{ __('maritime.news.subtitle') }}</p>
        </div>
        @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <form method="POST" action="{{ route('maritime-news.sync') }}">
                @csrf
                <button type="submit" class="ct-btn ct-btn-primary">{{ __('maritime.news.sync_button') }}</button>
            </form>
        @endif
    </div>

    @if (session('success'))
        <div class="ct-alert ct-alert-success">{{ session('success') }}</div>
    @endif

    <div class="ct-m-card">
        <form method="GET" action="{{ route('maritime-news.index') }}" class="ct-m-filter-bar">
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

            <button type="submit" class="ct-btn ct-btn-navy">{{ __('maritime.common.search') }}</button>
            @if (!empty($filters['port_id']) || !empty($filters['category']))
                <a href="{{ route('maritime-news.index') }}" class="ct-btn ct-btn-outline">{{ __('maritime.common.reset') }}</a>
            @endif
        </form>

        @if ($newsItems->isEmpty())
            <div class="ct-m-empty" style="padding:48px 20px;">
                <img src="{{ asset('images/CargoTrace_JEK_Mascot_Pack/06_Empty_States_System/jek-searching.png') }}" alt="JEK Maritime News" style="width:110px; height:110px; object-fit:contain; margin:0 auto 12px;">
                <h3 style="margin:0 0 8px; color:var(--ct-navy); font-size:16px;">{{ __('maritime.news.empty_title') }}</h3>
                <p style="margin:0 auto; max-width:520px;">{{ __('maritime.news.empty_description') }}</p>
            </div>
        @else
            <div class="ct-m-grid-2">
                @foreach ($newsItems as $item)
                    <article style="padding:18px; border:1px solid var(--ct-border); border-radius:12px; background:#fff; display:flex; flex-direction:column; gap:10px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span class="ct-pill ct-pill-navy">{{ $item->source_name }}</span>
                            <span style="font-size:11px; color:var(--ct-text-muted);">{{ $item->published_at?->format('d M Y H:i') ?? $item->fetched_at?->format('d M Y H:i') }}</span>
                        </div>
                        <h3 style="margin:0; font-size:15px; color:var(--ct-navy); line-height:1.45;">{{ $item->title }}</h3>
                        @if ($item->summary)
                            <p style="margin:0; font-size:12px; color:var(--ct-text-muted); line-height:1.6;">{{ $item->summary }}</p>
                        @endif
                        <div style="margin-top:auto; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                            <div>
                                @if ($item->port)
                                    <span class="ct-pill">{{ $item->port->city }}</span>
                                @endif
                            </div>
                            @if (preg_match('#^https?://#i', (string) $item->article_url))
                                <a href="{{ $item->article_url }}" target="_blank" rel="noopener noreferrer" class="ct-btn ct-btn-sm ct-btn-outline">
                                    {{ __('maritime.news.read_source') }} &rarr;
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="ct-pagination">{{ $newsItems->links() }}</div>
        @endif
    </div>
</div>
@endsection
