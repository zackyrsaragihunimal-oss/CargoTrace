<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool
    {
        return (bool) $user->is_active && (int) $notification->user_id === (int) $user->id;
    }

    public function markRead(User $user, Notification $notification): bool
    {
        return $this->view($user, $notification);
    }
}
