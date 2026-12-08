<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'guid',
        'guid_hash',
        'title',
        'summary',
        'image_url',
        'category',
        'raw_categories',
        'port_id',
        'port_tags',
        'published_at',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'raw_categories' => 'array',
            'port_tags' => 'array',
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    public function port(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'port_id');
    }

    public function scopePublishedVisible(Builder $query): Builder
    {
        return $query->where(function (Builder $builder): void {
            $builder->whereNull('published_at')
                ->orWhere('published_at', '<=', now()->addMinutes(5));
        });
    }
}
