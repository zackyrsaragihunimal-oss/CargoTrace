<?php

namespace App\Services;

use App\Models\Location;
use App\Models\MaritimeNews;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class MaritimeNewsService
{
    /**
     * Return latest cached/persisted maritime news articles; never generates fake headlines when empty.
     *
     * @return array{available: bool, items: Collection<int, MaritimeNews>, feed_error: string|null}
     */
    public function getLatestNews(int $limit = 12, ?int $portId = null, bool $forceSync = false): array
    {
        $ttl = (int) config('cargotrace.maritime_news.cache_ttl_minutes', 60);
        $cacheKey = 'cargotrace:maritime_news:last_sync';
        $feedError = null;

        if ($forceSync || ! Cache::has($cacheKey)) {
            $syncResult = $this->syncFeeds();
            $feedError = $syncResult['error'];
            Cache::put($cacheKey, now()->toIso8601String(), now()->addMinutes(max(5, $ttl)));
        }

        $query = MaritimeNews::query()->with('port:id,name,city,unlocode');

        if ($portId !== null) {
            $query->where('port_id', $portId);
        }

        $items = $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(min(50, max(1, $limit)))
            ->get();

        return [
            'available' => $items->isNotEmpty(),
            'items' => $items,
            'feed_error' => $items->isEmpty() ? $feedError : null,
        ];
    }

    /**
     * Fetch and parse official configured RSS/Atom feeds via Laravel HTTP Client.
     *
     * @return array{inserted: int, error: string|null}
     */
    public function syncFeeds(): array
    {
        $feeds = config('cargotrace.maritime_news.feeds', []);
        if (! is_array($feeds) || empty($feeds)) {
            return ['inserted' => 0, 'error' => 'no_feeds_configured'];
        }

        $ports = Location::query()
            ->where('is_active', true)
            ->where('is_sea_port', true)
            ->get(['id', 'name', 'city', 'unlocode', 'country']);

        $timeout = (int) config('cargotrace.external_api_timeout', 5);
        $inserted = 0;
        $lastError = null;

        foreach ($feeds as $feed) {
            $feedUrl = trim((string) ($feed['url'] ?? ''));
            $sourceName = trim((string) ($feed['name'] ?? 'Maritime Feed'));
            $category = (string) ($feed['category'] ?? 'GENERAL');

            if ($feedUrl === '') {
                continue;
            }

            try {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'User-Agent' => 'CargoTrace-Maritime/1.0',
                        'Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml',
                    ])
                    ->get($feedUrl);

                if (! $response->successful() || trim($response->body()) === '') {
                    $lastError = 'upstream_unavailable';
                    continue;
                }

                $parsedItems = $this->parseRssOrAtomXml($response->body());
                foreach (array_slice($parsedItems, 0, 12) as $entry) {
                    $articleUrl = trim((string) ($entry['link'] ?? ''));
                    $title = trim((string) ($entry['title'] ?? ''));

                    if ($articleUrl === '' || $title === '') {
                        continue;
                    }

                    $urlHash = hash('sha256', $articleUrl);
                    [$matchedPortId, $tags] = $this->matchRelevantPort($title . ' ' . ($entry['summary'] ?? ''), $ports);

                    $record = MaritimeNews::updateOrCreate(
                        ['url_hash' => $urlHash],
                        [
                            'source_name' => $sourceName,
                            'source_url' => $feedUrl,
                            'article_url' => mb_substr($articleUrl, 0, 500),
                            'title' => mb_substr($title, 0, 255),
                            'summary' => $entry['summary'] !== '' ? mb_substr($entry['summary'], 0, 1200) : null,
                            'category' => $category,
                            'port_id' => $matchedPortId,
                            'port_tags' => $tags ?: null,
                            'published_at' => $entry['published_at'],
                            'fetched_at' => now(),
                        ]
                    );

                    if ($record->wasRecentlyCreated) {
                        $inserted++;
                    }
                }
            } catch (Throwable) {
                $lastError = 'connection_failed';
            }
        }

        return ['inserted' => $inserted, 'error' => $lastError];
    }

    /**
     * @return array<int, array{title: string, link: string, summary: string, published_at: Carbon|null}>
     */
    private function parseRssOrAtomXml(string $xmlContent): array
    {
        $prev = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                return [];
            }

            $results = [];

            // Standard RSS 2.0 <channel><item>
            if (isset($xml->channel->item)) {
                foreach ($xml->channel->item as $item) {
                    $title = trim(strip_tags((string) ($item->title ?? '')));
                    $link = trim((string) ($item->link ?? ''));
                    $desc = trim(strip_tags(html_entity_decode((string) ($item->description ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    $pubDateRaw = trim((string) ($item->pubDate ?? ''));

                    $results[] = [
                        'title' => $title,
                        'link' => $link,
                        'summary' => preg_replace('/\s+/', ' ', $desc) ?: '',
                        'published_at' => $this->safeParseDate($pubDateRaw),
                    ];
                }

                return $results;
            }

            // Atom <feed><entry>
            if (isset($xml->entry)) {
                foreach ($xml->entry as $entry) {
                    $title = trim(strip_tags((string) ($entry->title ?? '')));
                    $link = '';
                    foreach ($entry->link as $linkNode) {
                        $href = (string) ($linkNode['href'] ?? '');
                        if ($href !== '') {
                            $link = $href;
                            break;
                        }
                    }
                    $desc = trim(strip_tags(html_entity_decode((string) ($entry->summary ?? $entry->content ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    $pubDateRaw = trim((string) ($entry->published ?? $entry->updated ?? ''));

                    $results[] = [
                        'title' => $title,
                        'link' => $link,
                        'summary' => preg_replace('/\s+/', ' ', $desc) ?: '',
                        'published_at' => $this->safeParseDate($pubDateRaw),
                    ];
                }
            }

            return $results;
        } catch (Throwable) {
            return [];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    private function safeParseDate(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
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
