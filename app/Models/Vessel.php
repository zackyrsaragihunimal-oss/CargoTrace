<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vessel extends Model
{
    use HasFactory;

    protected $fillable = [
        'imo_number',
        'mmsi',
        'call_sign',
        'name',
        'vessel_type',
        'flag_country',
        'flag_code',
        'carrier_id',
        'capacity_teu',
        'deadweight_tonnage',
        'service_speed_knots',
        'operational_status',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity_teu' => 'integer',
            'deadweight_tonnage' => 'decimal:2',
            'service_speed_knots' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function voyages(): HasMany
    {
        return $this->hasMany(Voyage::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(VesselPosition::class);
    }

    public function latestPosition(): HasOne
    {
        return $this->hasOne(VesselPosition::class)->latestOfMany('observed_at');
    }

    public function latestRealPosition(): HasOne
    {
        return $this->hasOne(VesselPosition::class)
            ->where('is_mock', false)
            ->latestOfMany('observed_at');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
