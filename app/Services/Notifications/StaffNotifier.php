<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\StaffAlert;
use Illuminate\Support\Facades\Notification;

/** Sends a StaffAlert to every active staff member holding a permission. */
class StaffNotifier
{
    public function notify(string $permission, string $title, string $body, string $url, string $kind = 'staff'): void
    {
        $recipients = User::query()->where('is_staff', true)->where('is_active', true)->with('roles.permissions')->get()
            ->filter(fn (User $u) => $u->hasPermission($permission));

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new StaffAlert($title, $body, $url, $kind));
        }
    }
}
