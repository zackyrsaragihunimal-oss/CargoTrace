<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Container extends Model
{
    use HasFactory;

    protected $fillable = [
        'container_number',
        'shipment_id',
        'voyage_id',
        'size_type',
        'seal_number',
        'tare_weight_kg',
        'max_payload_kg',
        'cargo_weight_kg',
        'volume_cbm',
        'temperature_c',
        'is_reefer',
        'is_hazmat',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tare_weight_kg' => 'decimal:2',
            'max_payload_kg' => 'decimal:2',
            'cargo_weight_kg' => 'decimal:2',
            'volume_cbm' => 'decimal:3',
            'temperature_c' => 'decimal:2',
            'is_reefer' => 'boolean',
            'is_hazmat' => 'boolean',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }
}
