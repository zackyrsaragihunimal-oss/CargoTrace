<?php

namespace App\Policies;

use App\Models\Container;
use App\Models\Shipment;
use App\Models\User;

class ContainerPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Container $container): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $shipment = $container->shipment;
        if (! $shipment instanceof Shipment) {
            return false;
        }

        return $user->can('view', $shipment);
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, Container $container): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOperator()) {
            return $container->shipment && $user->can('updateTracking', $container->shipment);
        }

        return false;
    }

    public function delete(User $user, Container $container): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }
}
