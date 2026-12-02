<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && in_array($user->role, ['admin', 'operator', 'customer'], true);
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOperator()) {
            return $shipment->operator_id !== null
                && (int) $shipment->operator_id === (int) $user->id;
        }

        if ($user->isCustomer()) {
            return (int) $shipment->customer_id === (int) $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function assignOperator(User $user, Shipment $shipment): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function cancel(User $user, Shipment $shipment): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function updateTracking(User $user, Shipment $shipment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator()
            && $shipment->operator_id !== null
            && (int) $shipment->operator_id === (int) $user->id;
    }

    public function updateLiveLocation(User $user, Shipment $shipment): bool
    {
        return $this->updateTracking($user, $shipment);
    }

    public function reportException(User $user, Shipment $shipment): bool
    {
        return $this->updateTracking($user, $shipment);
    }
}
