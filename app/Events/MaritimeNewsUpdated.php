<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MaritimeNewsUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<int, array<string, mixed>>  $articles
     * @param  array<string, mixed>  $feedHealth
     */
    public function __construct(
        public array $articles,
        public array $feedHealth,
        public int $insertedCount,
        public string $syncedAt
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('maritime.news'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'maritime.news.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'articles' => $this->articles,
            'feed_health' => $this->feedHealth,
            'inserted_count' => $this->insertedCount,
            'synced_at' => $this->syncedAt,
        ];
    }
}
