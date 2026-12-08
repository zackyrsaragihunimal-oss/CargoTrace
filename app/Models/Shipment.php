<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_number',
        'booking_reference',
        'bill_of_lading_number',
        'customer_id',
        'carrier_id',
        'voyage_id',
        'vessel_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'incoterms',
        'shipping_mode',
        'container_count',
        'total_weight_kg',
        'total_volume_m3',
        'expected_departure_at',
        'expected_arrival_at',
        'estimated_arrival_at',
        'actual_departure_at',
        'actual_arrival_at',
        'current_status',
        'maritime_notes',
        'created_by',
        'updated_by',
        'operator_id', // nullable, added for operator assignment
        'current_lat',
        'current_lng',
        'current_location_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'container_count' => 'integer',
            'total_weight_kg' => 'decimal:3',
            'total_volume_m3' => 'decimal:3',
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'current_location_updated_at' => 'datetime',
        ];
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class);
    }

    public function voyage(): BelongsTo
    {
        return $this->belongsTo(Voyage::class);
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function containers(): HasMany
    {
        return $this->hasMany(Container::class);
    }

    public function manifests(): HasMany
    {
        return $this->hasMany(Manifest::class);
    }

    /**
     * Batasi query shipment sesuai hak akses role pengguna.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isOperator()) {
            return $query->where('operator_id', $user->id);
        }

        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Filter shipment aktif yang melewati perkiraan waktu kedatangan.
     */
    public function scopeDelayed(Builder $query): Builder
    {
        return $query
            ->whereNotIn('current_status', ['DELIVERED', 'CANCELLED'])
            ->whereRaw('COALESCE(estimated_arrival_at, expected_arrival_at) < ?', [now()]);
    }

    public function isDemoRecord(): bool
    {
        $num = strtoupper((string) $this->shipment_number);

        return str_starts_with($num, 'CT-MAR-')
            || str_starts_with($num, 'CT-DEMO-')
            || str_starts_with($num, 'CT-GLOBAL-')
            || str_starts_with($num, 'CT-QA-')
            || ($this->relationLoaded('customer') && $this->customer?->isDemoAccount());
    }
}
