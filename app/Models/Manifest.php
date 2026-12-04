<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manifest extends Model
{
    use HasFactory;

    protected $fillable = [
        'manifest_number',
        'shipment_id',
        'voyage_id',
        'bill_of_lading_number',
        'shipper_name',
        'consignee_name',
        'notify_party',
        'customs_status',
        'total_packages',
        'gross_weight_kg',
        'total_volume_cbm',
        'issued_at',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_packages' => 'integer',
            'gross_weight_kg' => 'decimal:3',
            'total_volume_cbm' => 'decimal:3',
            'issued_at' => 'datetime',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }
}
