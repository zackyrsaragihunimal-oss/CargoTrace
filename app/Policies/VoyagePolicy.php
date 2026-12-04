<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Voyage;

class VoyagePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, Voyage $voyage): bool
    {
        return (bool) $user->is_active;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, Voyage $voyage): bool
    {
        return (bool) $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, Voyage $voyage): bool
    {
        return (bool) $user->is_active && $user->isAdmin();
    }
}
