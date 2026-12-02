<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function view(User $user, ShipmentException $exception): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOperator()) {
            $assignedToException = $exception->assigned_to !== null
                && (int) $exception->assigned_to === (int) $user->id;
            $assignedToShipment = $exception->shipment?->operator_id !== null
                && (int) $exception->shipment->operator_id === (int) $user->id;

            return $assignedToException || $assignedToShipment;
        }

        if ($user->isCustomer()) {
            return $exception->shipment !== null
                && (int) $exception->shipment->customer_id === (int) $user->id;
        }

        return false;
    }

    public function assign(User $user, ShipmentException $exception): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator()
            && $exception->assigned_to !== null
            && (int) $exception->assigned_to === (int) $user->id;
    }

    public function reopen(User $user, ShipmentException $exception): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }
}
