<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Shipment;

class Location extends Model
{
    use HasFactory;

    /** Kolom yang boleh diisi. */
    protected $fillable = [
        'code',
        'unlocode',
        'name',
        'location_type',
        'is_sea_port',
        'port_category',
        'berth_count',
        'max_draft_meters',
        'address',
        'city',
        'state_province',
        'country',
        'country_code',
        'latitude',
        'longitude',
        'timezone',
        'is_active',
    ];

    /** Konversi tipe data otomatis. */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
            'is_sea_port' => 'boolean',
            'berth_count' => 'integer',
            'max_draft_meters' => 'decimal:2',
        ];
    }

    /** Pengiriman yang menggunakan lokasi ini sebagai asal. */
    public function originShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'origin_location_id');
    }

    /** Pengiriman yang menggunakan lokasi ini sebagai tujuan. */
    public function destinationShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'destination_location_id');
    }

    /** Riwayat tracking yang tercatat pada lokasi ini. */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    public function originVoyages(): HasMany
    {
        return $this->hasMany(Voyage::class, 'origin_port_id');
    }

    public function destinationVoyages(): HasMany
    {
        return $this->hasMany(Voyage::class, 'destination_port_id');
    }

    public function voyageStops(): HasMany
    {
        return $this->hasMany(VoyageStop::class, 'port_id');
    }

    public function maritimeNews(): HasMany
    {
        return $this->hasMany(MaritimeNews::class, 'port_id');
    }
}
