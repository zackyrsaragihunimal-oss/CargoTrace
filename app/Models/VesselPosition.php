<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VesselPosition extends Model
{
    protected $fillable = [
        'vessel_id',
        'voyage_id',
        'latitude',
        'longitude',
        'speed_knots',
        'course_deg',
        'heading_deg',
        'nav_status',
        'source_provider',
        'feed_status',
        'is_mock',
        'observed_at',
        'fetched_at',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'speed_knots' => 'decimal:2',
            'course_deg' => 'decimal:2',
            'heading_deg' => 'integer',
            'is_mock' => 'boolean',
            'observed_at' => 'datetime',
            'fetched_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }
}
