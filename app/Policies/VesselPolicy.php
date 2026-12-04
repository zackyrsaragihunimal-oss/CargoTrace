<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vessel;

class VesselPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Vessel $vessel): bool
    {
        return (bool) $user->is_active;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function update(User $user, Vessel $vessel): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, Vessel $vessel): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }
}
