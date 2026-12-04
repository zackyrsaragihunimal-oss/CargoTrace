<?php

namespace App\Policies;

use App\Models\Manifest;
use App\Models\Shipment;
use App\Models\User;

class ManifestPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Manifest $manifest): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $shipment = $manifest->shipment;
        if (! $shipment instanceof Shipment) {
            return false;
        }

        return $user->can('view', $shipment);
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, Manifest $manifest): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOperator()) {
            return $manifest->shipment && $user->can('updateTracking', $manifest->shipment);
        }

        return false;
    }

    public function delete(User $user, Manifest $manifest): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }
}
