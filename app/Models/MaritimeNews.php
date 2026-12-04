<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaritimeNews extends Model
{
    protected $table = 'maritime_news';

    protected $fillable = [
        'source_name',
        'source_url',
        'article_url',
        'url_hash',
        'title',
        'summary',
        'category',
        'port_id',
        'port_tags',
        'published_at',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'port_tags' => 'array',
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    public function port(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'port_id');
    }
}
