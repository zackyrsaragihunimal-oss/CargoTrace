<?php

namespace App\Services;

use App\Events\MaritimeNewsUpdated;
use App\Models\Location;
use App\Models\MaritimeNews;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;
use Throwable;

class MaritimeNewsService
{
    public const SYNC_CACHE_KEY = 'cargotrace:maritime_news:last_sync';

    public const HEALTH_CACHE_KEY = 'cargotrace:maritime_news:feed_health';

    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_DELAYED = 'DELAYED';

    public const STATUS_ERROR = 'ERROR';

    public const STATUS_UNAVAILABLE = 'UNAVAILABLE';

    /**
     * Return persisted maritime news articles and per-feed health state; never fabricates headlines.
     *
     * @return array{
     *     available: bool,
     *     items: Collection<int, MaritimeNews>,
     *     feed_error: string|null,
     *     feed_health: array<string, mixed>
     * }
     */
    public function getLatestNews(int $limit = 12, ?int $portId = null, bool $forceSync = false): array
    {
        $feedError = null;

        if ($forceSync || ! Cache::has(self::SYNC_CACHE_KEY)) {
            $syncResult = $this->syncFeeds(force: $forceSync);
            $feedError = $syncResult['error'];
        }

        $query = MaritimeNews::query()
            ->publishedVisible()
            ->with('port:id,name,city,unlocode');

        if ($portId !== null) {
            $query->where('port_id', $portId);
        }

        $items = $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(min(50, max(1, $limit)))
            ->get();

        $health = $this->getFeedHealthSummary();

        return [
            'available' => $items->isNotEmpty(),
            'items' => $items,
            'feed_error' => $items->isEmpty() ? $feedError : null,
            'feed_health' => $health,
        ];
    }

    /**
     * Fetch and parse official RSS 2.0 / Atom feeds, persist new items idempotently, track statuses, and broadcast updates.
     *
     * @return array{
     *     inserted: int,
     *     error: string|null,
     *     feed_health: array<string, mixed>,
     *     new_articles: array<int, array<string, mixed>>
     * }
     */
    public function syncFeeds(bool $force = false, bool $broadcastNew = true): array
    {
        $feeds = config('cargotrace.maritime_news.feeds', []);
        if (! is_array($feeds) || empty($feeds)) {
            return [
                'inserted' => 0,
                'error' => 'no_feeds_configured',
                'feed_health' => $this->getFeedHealthSummary(),
                'new_articles' => [],
            ];
        }

        $ports = Location::query()
            ->where('is_active', true)
            ->where('is_sea_port', true)
            ->get(['id', 'name', 'city', 'unlocode', 'country']);

        $timeout = max(5, (int) config('cargotrace.external_api_timeout', 5), 10);
        $maxItems = max(1, (int) \App\Models\AppSetting::getValue(
            'maritime_news_limit',
            config('cargotrace.maritime_news.max_items_per_feed', 15)
        ));
        $ttl = max(1, (int) config('cargotrace.maritime_news.cache_ttl_minutes', 5));
        $userAgent = trim((string) config('cargotrace.maritime_news.user_agent', 'CargoTrace-Maritime/1.0'));

        $storedTelemetry = Cache::get(self::HEALTH_CACHE_KEY, []);
        $storedTelemetry = is_array($storedTelemetry) ? $storedTelemetry : [];
        $sourcesTelemetry = is_array($storedTelemetry['sources'] ?? null) ? $storedTelemetry['sources'] : [];

        $inserted = 0;
        $lastError = null;
        $newModels = [];

        foreach ($feeds as $feed) {
            $feedUrl = trim((string) ($feed['url'] ?? ''));
            $sourceName = trim((string) ($feed['name'] ?? 'Maritime Feed'));
            $category = (string) ($feed['category'] ?? 'GENERAL');
            $feedKey = (string) ($feed['key'] ?? hash('sha1', $feedUrl));

            if ($feedUrl === '') {
                continue;
            }

            $prevState = is_array($sourcesTelemetry[$feedKey] ?? null) ? $sourcesTelemetry[$feedKey] : [];
            $checkedAtIso = now()->toIso8601String();

            $headers = [
                'User-Agent' => $userAgent !== '' ? $userAgent : 'CargoTrace-Maritime/1.0',
                'Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
            ];

            if (! $force) {
                if (! empty($prevState['etag']) && is_string($prevState['etag'])) {
                    $headers['If-None-Match'] = $prevState['etag'];
                }
                if (! empty($prevState['last_modified']) && is_string($prevState['last_modified'])) {
                    $headers['If-Modified-Since'] = $prevState['last_modified'];
                }
            }

            try {
                $response = Http::timeout($timeout)->withHeaders($headers)->get($feedUrl);
                $httpStatus = $response->status();

                if ($httpStatus === 304) {
                    $sourcesTelemetry[$feedKey] = array_merge($prevState, [
                        'key' => $feedKey,
                        'source_name' => $sourceName,
                        'url' => $feedUrl,
                        'status' => self::STATUS_ACTIVE,
                        'http_status' => 304,
                        'last_checked_at' => $checkedAtIso,
                        'last_success_at' => $checkedAtIso,
                        'last_error' => null,
                        'inserted_last_run' => 0,
                    ]);
                    continue;
                }

                if ($httpStatus >= 500) {
                    $lastError = 'upstream_error';
                    $sourcesTelemetry[$feedKey] = $this->failedSourceState($prevState, $feedKey, $sourceName, $feedUrl, self::STATUS_ERROR, $httpStatus, 'upstream_server_error', $checkedAtIso);
                    continue;
                }

                if (! $response->successful() || trim($response->body()) === '') {
                    $lastError = 'upstream_unavailable';
                    $sourcesTelemetry[$feedKey] = $this->failedSourceState($prevState, $feedKey, $sourceName, $feedUrl, self::STATUS_UNAVAILABLE, $httpStatus, 'upstream_unavailable', $checkedAtIso);
                    continue;
                }

                $parsed = $this->parseRssOrAtomXml($response->body());
                if (! $parsed['valid_xml']) {
                    $lastError = 'invalid_xml';
                    $sourcesTelemetry[$feedKey] = $this->failedSourceState($prevState, $feedKey, $sourceName, $feedUrl, self::STATUS_ERROR, $httpStatus, 'invalid_xml', $checkedAtIso);
                    continue;
                }

                $feedInserted = 0;
                foreach (array_slice($parsed['items'], 0, $maxItems) as $entry) {
                    $created = $this->persistParsedEntry($entry, $sourceName, $feedUrl, $category, $ports);
                    if ($created !== null) {
                        $created->loadMissing('port:id,name,city,unlocode');
                        $newModels[] = $created;
                        $feedInserted++;
                        $inserted++;
                    }
                }

                $sourcesTelemetry[$feedKey] = [
                    'key' => $feedKey,
                    'source_name' => $sourceName,
                    'url' => $feedUrl,
                    'status' => self::STATUS_ACTIVE,
                    'http_status' => $httpStatus,
                    'last_checked_at' => $checkedAtIso,
                    'last_success_at' => $checkedAtIso,
                    'last_error' => null,
                    'etag' => $response->header('ETag') ?: ($prevState['etag'] ?? null),
                    'last_modified' => $response->header('Last-Modified') ?: ($prevState['last_modified'] ?? null),
                    'articles_last_seen' => count($parsed['items']),
                    'inserted_last_run' => $feedInserted,
                ];
            } catch (Throwable $exception) {
                $lastError = 'connection_failed';
                $sourcesTelemetry[$feedKey] = $this->failedSourceState($prevState, $feedKey, $sourceName, $feedUrl, self::STATUS_UNAVAILABLE, null, 'connection_failed', $checkedAtIso);
                Log::warning('Maritime news feed sync failed', [
                    'source' => $sourceName,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        Cache::put(self::HEALTH_CACHE_KEY, [
            'updated_at' => now()->toIso8601String(),
            'sources' => $sourcesTelemetry,
        ], now()->addDays(30));

        Cache::put(self::SYNC_CACHE_KEY, now()->toIso8601String(), now()->addMinutes($ttl));

        $healthSummary = $this->getFeedHealthSummary();
        $serializedArticles = array_map(
            fn (MaritimeNews $item) => $this->serializeArticle($item),
            $newModels
        );

        if ($broadcastNew && ! empty($serializedArticles)) {
            try {
                broadcast(new MaritimeNewsUpdated(
                    articles: $serializedArticles,
                    feedHealth: $healthSummary,
                    insertedCount: $inserted,
                    syncedAt: now()->toIso8601String()
                ));
            } catch (Throwable $exception) {
                Log::warning('Maritime news Reverb broadcast failed', [
                    'inserted' => $inserted,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return [
            'inserted' => $inserted,
            'error' => $lastError,
            'feed_health' => $healthSummary,
            'new_articles' => $serializedArticles,
        ];
    }

    /**
     * Evaluate current health across all configured RSS/Atom sources without discarding cached last_success_at.
     *
     * @return array{
     *     status: string,
     *     last_success_at: string|null,
     *     last_success_human: string|null,
     *     last_checked_at: string|null,
     *     last_checked_human: string|null,
     *     total_articles: int,
     *     sources: array<int, array<string, mixed>>
     * }
     */
    public function getFeedHealthSummary(): array
    {
        $feeds = config('cargotrace.maritime_news.feeds', []);
        $telemetry = Cache::get(self::HEALTH_CACHE_KEY, []);
        $storedSources = is_array($telemetry['sources'] ?? null) ? $telemetry['sources'] : [];
        $delayedThreshold = max(5, (int) config('cargotrace.maritime_news.delayed_threshold_minutes', 30));

        $sources = [];
        $latestSuccess = null;
        $latestChecked = null;
        $activeCount = 0;
        $delayedCount = 0;
        $errorCount = 0;
        $unavailableCount = 0;

        foreach ((array) $feeds as $feed) {
            $feedUrl = trim((string) ($feed['url'] ?? ''));
            $sourceName = trim((string) ($feed['name'] ?? 'Maritime Feed'));
            $feedKey = (string) ($feed['key'] ?? hash('sha1', $feedUrl));
            $state = is_array($storedSources[$feedKey] ?? null) ? $storedSources[$feedKey] : [];

            $status = (string) ($state['status'] ?? '');
            $lastSuccess = ! empty($state['last_success_at']) ? $this->safeParseDate((string) $state['last_success_at']) : null;
            $lastChecked = ! empty($state['last_checked_at']) ? $this->safeParseDate((string) $state['last_checked_at']) : null;

            if ($status === '') {
                $status = self::STATUS_UNAVAILABLE;
            } elseif ($status === self::STATUS_ACTIVE && $lastSuccess !== null && $lastSuccess->lt(now()->subMinutes($delayedThreshold))) {
                $status = self::STATUS_DELAYED;
            }

            match ($status) {
                self::STATUS_ACTIVE => $activeCount++,
                self::STATUS_DELAYED => $delayedCount++,
                self::STATUS_ERROR => $errorCount++,
                default => $unavailableCount++,
            };

            if ($lastSuccess !== null && ($latestSuccess === null || $lastSuccess->gt($latestSuccess))) {
                $latestSuccess = $lastSuccess;
            }
            if ($lastChecked !== null && ($latestChecked === null || $lastChecked->gt($latestChecked))) {
                $latestChecked = $lastChecked;
            }

            $sources[] = [
                'key' => $feedKey,
                'source_name' => $sourceName,
                'url' => $feedUrl,
                'status' => $status,
                'http_status' => $state['http_status'] ?? null,
                'last_error' => $state['last_error'] ?? null,
                'last_success_at' => $lastSuccess?->toIso8601String(),
                'last_success_human' => $lastSuccess?->format('d M Y H:i'),
                'last_checked_at' => $lastChecked?->toIso8601String(),
                'last_checked_human' => $lastChecked?->format('d M Y H:i'),
                'inserted_last_run' => (int) ($state['inserted_last_run'] ?? 0),
            ];
        }

        // Fall back to latest DB fetched_at only if cache was cleared after previous historical sync.
        if ($latestSuccess === null) {
            $latestDbFetched = MaritimeNews::query()->max('fetched_at');
            if ($latestDbFetched) {
                $latestSuccess = $this->safeParseDate((string) $latestDbFetched);
            }
        }

        $totalSources = count($sources);
        if ($totalSources === 0) {
            $overallStatus = self::STATUS_UNAVAILABLE;
        } elseif ($activeCount === $totalSources) {
            $overallStatus = self::STATUS_ACTIVE;
        } elseif ($activeCount > 0 || $delayedCount > 0) {
            $overallStatus = ($errorCount > 0 || $unavailableCount > 0 || $delayedCount > 0)
                ? self::STATUS_DELAYED
                : self::STATUS_ACTIVE;
        } elseif ($errorCount > 0) {
            $overallStatus = self::STATUS_ERROR;
        } else {
            $overallStatus = self::STATUS_UNAVAILABLE;
        }

        return [
            'status' => $overallStatus,
            'last_success_at' => $latestSuccess?->toIso8601String(),
            'last_success_human' => $latestSuccess?->format('d M Y H:i'),
            'last_checked_at' => $latestChecked?->toIso8601String(),
            'last_checked_human' => $latestChecked?->format('d M Y H:i'),
            'total_articles' => MaritimeNews::query()->count(),
            'sources' => $sources,
        ];
    }

    /**
     * Format a MaritimeNews model cleanly for WebSocket broadcasts and JSON APIs.
     *
     * @return array<string, mixed>
     */
    public function serializeArticle(MaritimeNews $item): array
    {
        return [
            'id' => $item->id,
            'source_name' => $item->source_name,
            'source_url' => $item->source_url,
            'article_url' => $item->article_url,
            'url_hash' => $item->url_hash,
            'guid' => $item->guid,
            'title' => $item->title,
            'summary' => $item->summary,
            'image_url' => $item->image_url,
            'category' => $item->category,
            'raw_categories' => $item->raw_categories ?? [],
            'port_id' => $item->port_id,
            'port_city' => $item->port?->city,
            'port_tags' => $item->port_tags ?? [],
            'published_at' => $item->published_at?->toIso8601String(),
            'published_at_human' => $item->published_at?->format('d M Y H:i'),
            'fetched_at' => $item->fetched_at?->toIso8601String(),
            'fetched_at_human' => $item->fetched_at?->format('d M Y H:i'),
        ];
    }

    /**
     * Parse standard RSS 2.0 or Atom XML cleanly without inventing missing metadata.
     *
     * @return array{
     *     valid_xml: bool,
     *     items: array<int, array{
     *         title: string,
     *         link: string,
     *         guid: string,
     *         summary: string,
     *         image_url: string|null,
     *         categories: array<int, string>,
     *         published_at: Carbon|null
     *     }>
     * }
     */
    public function parseRssOrAtomXml(string $xmlContent): array
    {
        $prev = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($xmlContent, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                return ['valid_xml' => false, 'items' => []];
            }

            $results = [];

            // Standard RSS 2.0 <channel><item>
            if (isset($xml->channel->item)) {
                foreach ($xml->channel->item as $item) {
                    $title = $this->cleanText((string) ($item->title ?? ''), 255);
                    $link = $this->sanitizeHttpUrl((string) ($item->link ?? ''));
                    $guidRaw = trim((string) ($item->guid ?? ''));
                    $guid = $guidRaw !== '' ? mb_substr($guidRaw, 0, 500) : ($link ?? '');

                    $rawDesc = (string) ($item->description ?? '');
                    $contentHtml = $this->extractNamespacedContentEncoded($item);
                    $summaryText = $this->cleanText(
                        html_entity_decode($rawDesc !== '' ? $rawDesc : $contentHtml, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        1200
                    );

                    $categories = [];
                    foreach ($item->category ?? [] as $catNode) {
                        $cat = $this->cleanText((string) $catNode, 60);
                        if ($cat !== '') {
                            $categories[] = $cat;
                        }
                    }

                    $pubInfo = $this->parsePublishedDate(trim((string) ($item->pubDate ?? '')));

                    $results[] = [
                        'title' => $title,
                        'link' => $link ?? '',
                        'guid' => $guid,
                        'summary' => $summaryText,
                        'image_url' => $this->extractImageUrl($item, $contentHtml . ' ' . $rawDesc),
                        'categories' => array_values(array_unique($categories)),
                        'published_at' => $pubInfo['published_at'],
                        'invalid_future_date' => $pubInfo['invalid_future_date'],
                    ];
                }

                return ['valid_xml' => true, 'items' => $results];
            }

            // Atom <feed><entry>
            if (isset($xml->entry)) {
                foreach ($xml->entry as $entry) {
                    $title = $this->cleanText((string) ($entry->title ?? ''), 255);
                    $link = $this->extractAtomArticleLink($entry);
                    $enclosureImage = $this->extractAtomEnclosureImage($entry);
                    $guidRaw = trim((string) ($entry->id ?? ''));
                    $guid = $guidRaw !== '' ? mb_substr($guidRaw, 0, 500) : ($link ?? '');

                    $rawSummary = (string) ($entry->summary ?? $entry->content ?? '');
                    $summaryText = $this->cleanText(html_entity_decode($rawSummary, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 1200);

                    $categories = [];
                    foreach ($entry->category ?? [] as $catNode) {
                        $term = trim((string) ($catNode['term'] ?? $catNode['label'] ?? (string) $catNode));
                        if ($term !== '') {
                            $categories[] = mb_substr($term, 0, 60);
                        }
                    }

                    $pubRaw = trim((string) ($entry->published ?? $entry->updated ?? ''));
                    $pubInfo = $this->parsePublishedDate($pubRaw);

                    $results[] = [
                        'title' => $title,
                        'link' => $link ?? '',
                        'guid' => $guid,
                        'summary' => $summaryText,
                        'image_url' => $enclosureImage ?? $this->extractImageUrl($entry, $rawSummary),
                        'categories' => array_values(array_unique($categories)),
                        'published_at' => $pubInfo['published_at'],
                        'invalid_future_date' => $pubInfo['invalid_future_date'],
                    ];
                }

                return ['valid_xml' => true, 'items' => $results];
            }

            return ['valid_xml' => true, 'items' => []];
        } catch (Throwable) {
            return ['valid_xml' => false, 'items' => []];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    /**
     * Persist an entry idempotently using BOTH guid_hash and url_hash; returns model ONLY if newly created.
     *
     * @param  array<string, mixed>  $entry
     * @param  Collection<int, Location>  $ports
     */
    private function persistParsedEntry(
        array $entry,
        string $sourceName,
        string $feedUrl,
        string $category,
        Collection $ports
    ): ?MaritimeNews {
        $articleUrl = $this->sanitizeHttpUrl((string) ($entry['link'] ?? ''));
        $title = trim((string) ($entry['title'] ?? ''));

        if ($articleUrl === null || $title === '' || ! empty($entry['invalid_future_date'])) {
            return null;
        }

        $normalizedUrl = mb_substr($articleUrl, 0, 500);
        $urlHash = hash('sha256', $normalizedUrl);
        $guid = trim((string) ($entry['guid'] ?? ''));
        $normalizedGuid = mb_substr($guid !== '' ? $guid : $normalizedUrl, 0, 500);
        $guidHash = hash('sha256', $normalizedGuid);

        $summary = trim((string) ($entry['summary'] ?? ''));
        $imageUrl = $this->sanitizeHttpUrl($entry['image_url'] ?? null);
        $rawCategories = is_array($entry['categories'] ?? null) && ! empty($entry['categories'])
            ? array_values($entry['categories'])
            : null;

        [$matchedPortId, $tags] = $this->matchRelevantPort($title . ' ' . $summary, $ports);

        return DB::transaction(function () use (
            $urlHash,
            $guidHash,
            $normalizedGuid,
            $normalizedUrl,
            $sourceName,
            $feedUrl,
            $title,
            $summary,
            $imageUrl,
            $category,
            $rawCategories,
            $matchedPortId,
            $tags,
            $entry
        ): ?MaritimeNews {
            $existing = MaritimeNews::query()
                ->where('guid_hash', $guidHash)
                ->orWhere('url_hash', $urlHash)
                ->first();

            if ($existing !== null) {
                // Enrich missing metadata safely without duplicating or counting as a new article.
                $updates = [];
                if ($existing->guid_hash === null) {
                    $updates['guid'] = $normalizedGuid;
                    $updates['guid_hash'] = $guidHash;
                }
                if ($existing->image_url === null && $imageUrl !== null) {
                    $updates['image_url'] = mb_substr($imageUrl, 0, 500);
                }
                if ($existing->raw_categories === null && $rawCategories !== null) {
                    $updates['raw_categories'] = $rawCategories;
                }
                if (! empty($updates)) {
                    $existing->update($updates);
                }

                return null;
            }

            return MaritimeNews::create([
                'source_name' => $sourceName,
                'source_url' => mb_substr($feedUrl, 0, 500),
                'article_url' => $normalizedUrl,
                'url_hash' => $urlHash,
                'guid' => $normalizedGuid,
                'guid_hash' => $guidHash,
                'title' => mb_substr($title, 0, 255),
                'summary' => $summary !== '' ? mb_substr($summary, 0, 1200) : null,
                'image_url' => $imageUrl !== null ? mb_substr($imageUrl, 0, 500) : null,
                'category' => $category,
                'raw_categories' => $rawCategories,
                'port_id' => $matchedPortId,
                'port_tags' => $tags ?: null,
                'published_at' => $entry['published_at'] ?? null,
                'fetched_at' => now(),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $prevState
     * @return array<string, mixed>
     */
    private function failedSourceState(
        array $prevState,
        string $feedKey,
        string $sourceName,
        string $feedUrl,
        string $status,
        ?int $httpStatus,
        string $errorCode,
        string $checkedAtIso
    ): array {
        return array_merge($prevState, [
            'key' => $feedKey,
            'source_name' => $sourceName,
            'url' => $feedUrl,
            'status' => $status,
            'http_status' => $httpStatus,
            'last_checked_at' => $checkedAtIso,
            // Preserve prior last_success_at strictly so UI always reflects true last successful update.
            'last_success_at' => $prevState['last_success_at'] ?? null,
            'last_error' => $errorCode,
            'inserted_last_run' => 0,
        ]);
    }

    private function extractAtomArticleLink(SimpleXMLElement $entry): ?string
    {
        $fallback = null;
        foreach ($entry->link ?? [] as $linkNode) {
            $rel = strtolower(trim((string) ($linkNode['rel'] ?? 'alternate')));
            $href = $this->sanitizeHttpUrl((string) ($linkNode['href'] ?? ''));
            if ($href === null) {
                continue;
            }
            if ($rel === 'alternate' || $rel === '') {
                return $href;
            }
            $fallback ??= $href;
        }

        return $fallback;
    }

    private function extractAtomEnclosureImage(SimpleXMLElement $entry): ?string
    {
        foreach ($entry->link ?? [] as $linkNode) {
            $rel = strtolower(trim((string) ($linkNode['rel'] ?? '')));
            $type = strtolower(trim((string) ($linkNode['type'] ?? '')));
            if ($rel === 'enclosure' && str_starts_with($type, 'image/')) {
                return $this->sanitizeHttpUrl((string) ($linkNode['href'] ?? ''));
            }
        }

        return null;
    }

    private function extractNamespacedContentEncoded(SimpleXMLElement $node): string
    {
        $namespaces = $node->getNamespaces(true);
        if (! isset($namespaces['content'])) {
            return '';
        }

        $contentNs = $node->children($namespaces['content']);

        return (string) ($contentNs->encoded ?? '');
    }

    private function extractImageUrl(SimpleXMLElement $node, string $htmlFallback): ?string
    {
        $namespaces = $node->getNamespaces(true);
        if (isset($namespaces['media'])) {
            $media = $node->children($namespaces['media']);
            foreach (['content', 'thumbnail'] as $tag) {
                if (isset($media->{$tag})) {
                    $url = $this->sanitizeHttpUrl((string) ($media->{$tag}->attributes()['url'] ?? ''));
                    if ($url !== null) {
                        return $url;
                    }
                }
            }
        }

        if (isset($node->enclosure)) {
            $encType = strtolower(trim((string) ($node->enclosure->attributes()['type'] ?? '')));
            if ($encType === '' || str_starts_with($encType, 'image/')) {
                $url = $this->sanitizeHttpUrl((string) ($node->enclosure->attributes()['url'] ?? ''));
                if ($url !== null) {
                    return $url;
                }
            }
        }

        if ($htmlFallback !== '' && preg_match('/<img\b[^>]+src=["\']([^"\']+)["\']/i', $htmlFallback, $matches)) {
            return $this->sanitizeHttpUrl($matches[1]);
        }

        return null;
    }

    private function sanitizeHttpUrl(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || preg_match('#^https?://#i', $trimmed) !== 1) {
            return null;
        }

        return filter_var($trimmed, FILTER_VALIDATE_URL) !== false ? $trimmed : null;
    }

    private function cleanText(string $value, int $maxLength): string
    {
        $stripped = trim(strip_tags($value));
        $collapsed = preg_replace('/\s+/', ' ', $stripped) ?? '';

        return mb_substr(trim($collapsed), 0, $maxLength);
    }

    private function safeParseDate(string $value): ?Carbon
    {
        return $this->parsePublishedDate($value)['published_at'];
    }

    /**
     * Reject timestamps before year 2000 or more than 10 minutes in the future (clock skew tolerance).
     *
     * @return array{published_at: ?Carbon, invalid_future_date: bool}
     */
    private function parsePublishedDate(string $value): array
    {
        if ($value === '') {
            return ['published_at' => null, 'invalid_future_date' => false];
        }

        try {
            $parsed = CarbonImmutable::parse($value);
            if ($parsed->year < 2000) {
                return ['published_at' => null, 'invalid_future_date' => false];
            }

            if ($parsed->gt(CarbonImmutable::now('UTC')->addMinutes(10))) {
                return ['published_at' => null, 'invalid_future_date' => true];
            }

            return [
                'published_at' => Carbon::instance($parsed)->timezone(config('app.timezone', 'UTC')),
                'invalid_future_date' => false,
            ];
        } catch (Throwable) {
            return ['published_at' => null, 'invalid_future_date' => false];
        }
    }

    /**
     * @param  Collection<int, Location>  $ports
     * @return array{0: int|null, 1: array<int, string>}
     */
    private function matchRelevantPort(string $haystack, Collection $ports): array
    {
        $lower = mb_strtolower($haystack);
        $matchedId = null;
        $tags = [];

        foreach ($ports as $port) {
            $terms = array_filter([
                mb_strtolower(trim($port->city ?? '')),
                mb_strtolower(trim($port->unlocode ?? '')),
            ]);

            foreach ($terms as $term) {
                if (strlen($term) >= 4 && str_contains($lower, $term)) {
                    $matchedId ??= $port->id;
                    $tags[] = $port->city;
                    break;
                }
            }
        }

        return [$matchedId, array_values(array_unique($tags))];
    }
}
