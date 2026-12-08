<?php

namespace App\Console\Commands;

use App\Services\MaritimeNewsService;
use Illuminate\Console\Command;

class SyncMaritimeNews extends Command
{
    protected $signature = 'maritime:news-sync
        {--force : Bypass conditional HTTP ETag / Last-Modified headers and fetch full feeds}
        {--no-broadcast : Persist new articles without dispatching WebSocket broadcast events}';

    protected $description = 'Fetch external maritime RSS/Atom feeds (gCaptain & The Maritime Executive), deduplicate by GUID/link, and broadcast new items.';

    public function handle(MaritimeNewsService $newsService): int
    {
        $result = $newsService->syncFeeds(
            force: (bool) $this->option('force'),
            broadcastNew: ! (bool) $this->option('no-broadcast')
        );

        $health = $result['feed_health'];
        $rows = [];
        foreach ($health['sources'] ?? [] as $src) {
            $rows[] = [
                $src['source_name'] ?? '-',
                $src['status'] ?? 'UNAVAILABLE',
                $src['http_status'] ?? '-',
                $src['inserted_last_run'] ?? 0,
                $src['last_success_human'] ?? ($src['last_success_at'] ?? '-'),
                $src['last_error'] ?? '-',
            ];
        }

        if (! empty($rows)) {
            $this->table(['Source', 'Status', 'HTTP', 'New', 'Last Success', 'Error'], $rows);
        }

        $this->info(sprintf(
            'Maritime News sync finished. Overall=%s, Newly inserted=%d, Total stored=%d.',
            $health['status'] ?? 'UNAVAILABLE',
            $result['inserted'],
            $health['total_articles'] ?? 0
        ));

        return in_array($health['status'] ?? '', [
            MaritimeNewsService::STATUS_ACTIVE,
            MaritimeNewsService::STATUS_DELAYED,
        ], true) ? self::SUCCESS : self::FAILURE;
    }
}
