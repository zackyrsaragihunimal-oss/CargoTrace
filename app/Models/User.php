<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\RoutesNotifications;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, RoutesNotifications;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'preferred_language',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function operatorShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'operator_id');
    }

    public function createdShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'created_by');
    }

    public function updatedShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'updated_by');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'created_by');
    }

    public function reportedExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'reported_by');
    }

    public function assignedExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'assigned_to');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    // Legacy relation expected by existing tests
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'customer_id');
    }

    public function createdManifests(): HasMany
    {
        return $this->hasMany(Manifest::class, 'created_by');
    }

    public function isDemoAccount(): bool
    {
        $email = strtolower((string) $this->email);

        return str_ends_with($email, '@cargotrace-demo.test')
            || str_ends_with($email, '@cargotrace-qa.local')
            || in_array($email, ['demo.admin@cargotrace-demo.test', 'demo.operator@cargotrace-demo.test'], true);
    }
}
