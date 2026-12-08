@props([
    'news',
    'feedHealth' => null,
    'canSync' => false,
    'compact' => false,
    'compactEmpty' => false,
    'portId' => null,
    'filterCategory' => null,
    'maxItems' => 12,
    'title' => null,
    'subtitle' => null,
    'showViewAll' => true,
])

@php
    $items = $news instanceof \Illuminate\Contracts\Pagination\Paginator
        ? collect($news->items())
        : collect($news ?? []);
    $overallStatus = strtoupper((string) ($feedHealth['status'] ?? ($items->isNotEmpty() ? 'ACTIVE' : 'UNAVAILABLE')));
    $lastUpdatedDisplay = $feedHealth['last_success_human'] ?? ($items->first()?->fetched_at?->format('d M Y H:i') ?? '-');
@endphp

<section
    class="ct-m-card"
    id="maritime-news-live-panel"
    data-maritime-news-widget
    data-locale="{{ app()->getLocale() }}"
    data-compact="{{ $compact ? 'true' : 'false' }}"
    data-max-items="{{ (int) $maxItems }}"
    data-filter-port-id="{{ $portId ?? '' }}"
    data-filter-category="{{ $filterCategory ?? '' }}"
    data-live-connected="{{ __('maritime.news.ws_live') }}"
    data-live-standby="{{ __('maritime.news.ws_standby') }}"
    data-new-article-toast="{{ __('maritime.news.new_article_toast') }}"
    data-read-source-label="{{ __('maritime.news.read_source') }}"
    data-published-label="{{ __('maritime.news.published_at_label') }}"
    data-fetched-label="{{ __('maritime.news.fetched_at_label') }}"
    data-placeholder-label="{{ __('maritime.news.image_unavailable') }}"
>
    <div class="ct-m-card-header">
        <div>
            <h3>{{ $title ?? __('maritime.news.title') }}</h3>
            @if ($subtitle !== '')
                <p>{{ $subtitle ?? __('maritime.news.subtitle') }}</p>
            @endif
        </div>
        <div class="ct-m-actions">
            <span class="ct-pill ct-pill-slate" data-news-live-badge aria-live="polite">
                {{ __('maritime.news.ws_standby') }}
            </span>
            <x-ui.status-badge
                data-news-feed-status
                :status="$overallStatus"
                :label="__('maritime.news.statuses.' . $overallStatus)"
            />
            @if ($showViewAll && !request()->routeIs('maritime-news.index'))
                <a href="{{ route('maritime-news.index', array_filter(['port_id' => $portId])) }}" class="ct-btn ct-btn-sm ct-btn-outline">
                    {{ __('maritime.news.view_all') }}
                </a>
            @endif
            @if ($canSync)
                <form method="POST" action="{{ route('maritime-news.sync') }}">
                    @csrf
                    <button type="submit" class="ct-btn ct-btn-sm ct-btn-primary">
                        <x-ui.icon name="news" />
                        <span>{{ __('maritime.news.sync_button') }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="ct-news-health-bar">
        <div>
            <strong>{{ __('maritime.news.last_updated_label') }}:</strong>
            <span class="ct-tabular" data-news-last-updated>{{ $lastUpdatedDisplay }}</span>
        </div>

        @if (!empty($feedHealth['sources']))
            <div class="ct-news-sources-list">
                @foreach ($feedHealth['sources'] as $src)
                    @php $srcStatus = strtoupper((string) ($src['status'] ?? 'UNAVAILABLE')); @endphp
                    <span class="ct-news-source-chip">
                        <span>{{ $src['source_name'] }}</span>
                        <x-ui.status-badge
                            :status="$srcStatus"
                            :label="__('maritime.news.statuses.' . $srcStatus)"
                        />
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    @if (in_array($overallStatus, ['ERROR', 'DELAYED', 'UNAVAILABLE'], true) && $items->isNotEmpty())
        <div class="ct-alert ct-alert-info" style="margin-bottom:14px;">
            {{ __('maritime.news.retained_on_error') }}
        </div>
    @endif

    @if ($items->isEmpty())
        @php
            $emptyTitle = $portId ? __('maritime.news.port_empty_title') : __('maritime.news.empty_title');
            $emptyDesc = $portId ? __('maritime.news.port_empty_description') : __('maritime.news.empty_description');
        @endphp
        <div data-news-empty-state>
            @if ($compactEmpty)
                <div class="ct-news-empty-compact">
                    <x-ui.icon name="news" :size="18" />
                    <div>
                        <strong>{{ $emptyTitle }}</strong>
                        <span>{{ $emptyDesc }}</span>
                    </div>
                </div>
            @else
                <x-ui.empty-state
                    :title="$emptyTitle"
                    :description="$emptyDesc"
                    mascot="images/CargoTrace_JEK_Mascot_Pack/06_Empty_States_System/jek-searching.png"
                />
            @endif
        </div>
        <div class="ct-news-grid" data-maritime-news-feed></div>
    @else
        <div class="ct-news-grid" data-maritime-news-feed>
            @foreach ($items as $item)
                <article class="ct-news-card" data-news-hash="{{ $item->url_hash }}" data-news-id="{{ $item->id }}">
                    @if (preg_match('#^https?://#i', (string) ($item->image_url ?? '')))
                        <div class="ct-news-media-wrap {{ $compact ? 'ct-news-media-wrap-compact' : '' }}">
                            <img src="{{ $item->image_url }}" alt="{{ $item->title }}" loading="lazy" class="ct-news-thumb">
                        </div>
                    @endif

                    <div class="ct-news-card-top">
                        <x-ui.status-badge tone="navy" :label="$item->source_name" />
                        <span class="ct-tabular ct-news-date">
                            {{ $item->published_at?->format('d M Y · H:i') ?? '-' }}
                        </span>
                    </div>

                    <h4 class="ct-news-title">{{ $item->title }}</h4>

                    @if ($item->summary)
                        <p class="ct-news-summary">{{ $item->summary }}</p>
                    @endif

                    <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                        @if ($item->port)
                            <x-ui.status-badge tone="teal" :label="$item->port->city" />
                        @endif
                        @if (!empty($item->raw_categories))
                            @foreach (array_slice((array) $item->raw_categories, 0, 2) as $rawCat)
                                <x-ui.status-badge tone="slate" :label="$rawCat" />
                            @endforeach
                        @elseif ($item->category)
                            <x-ui.status-badge tone="slate" :label="$item->category" />
                        @endif
                    </div>

                    <div class="ct-news-meta-footer">
                        <small class="ct-tabular" style="font-size:11px; color:var(--ct-text-light);">
                            {{ __('maritime.news.fetched_at_label') }}: {{ $item->fetched_at?->format('d M Y H:i') ?? '-' }}
                        </small>
                        @if (preg_match('#^https?://#i', (string) $item->article_url))
                            <a href="{{ $item->article_url }}" target="_blank" rel="noopener noreferrer" class="ct-btn ct-btn-sm ct-btn-outline">
                                {{ __('maritime.news.read_source') }} &rarr;
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
