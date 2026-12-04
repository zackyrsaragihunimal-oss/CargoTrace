<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voyage extends Model
{
    use HasFactory;

    protected $fillable = [
        'voyage_number',
        'vessel_id',
        'carrier_id',
        'origin_port_id',
        'destination_port_id',
        'service_lane',
        'scheduled_departure_at',
        'scheduled_arrival_at',
        'estimated_arrival_at',
        'actual_departure_at',
        'actual_arrival_at',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_departure_at' => 'datetime',
            'scheduled_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
        ];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function originPort(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_port_id');
    }

    public function destinationPort(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_port_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(VoyageStop::class)->orderBy('stop_order');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function containers(): HasMany
    {
        return $this->hasMany(Container::class);
    }

    public function manifests(): HasMany
    {
        return $this->hasMany(Manifest::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(VesselPosition::class);
    }
}
