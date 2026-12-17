<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;

/**
 * Cada quien solo puede marcar o borrar sus propias notificaciones.
 */
class NotificationPolicy
{
    public function update(User $user, Notification $notification): bool
    {
        return (int) $notification->user_id === (int) $user->id;
    }
}
