<?php

namespace App\Notifications;

use App\Enums\Badge;
use Illuminate\Notifications\Notification;

/**
 * Has conseguido una insignia (#269): un aviso en la web, sin email, que sale al
 * cargar la siguiente página y se borra al verlo. Sin el libro (ADR-0010).
 */
class BadgeEarned extends Notification
{
    public function __construct(public readonly Badge $badge) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{badge: string} */
    public function toArray(object $notifiable): array
    {
        return ['badge' => $this->badge->value];
    }
}
