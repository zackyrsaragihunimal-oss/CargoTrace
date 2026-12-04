<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoyageStop extends Model
{
    protected $fillable = [
        'voyage_id',
        'port_id',
        'stop_order',
        'stop_type',
        'scheduled_arrival_at',
        'scheduled_departure_at',
        'actual_arrival_at',
        'actual_departure_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'stop_order' => 'integer',
            'scheduled_arrival_at' => 'datetime',
            'scheduled_departure_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
        ];
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function port(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'port_id');
    }
}
