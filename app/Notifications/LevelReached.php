<?php

namespace App\Notifications;

use App\Enums\Level;
use Illuminate\Notifications\Notification;

/**
 * Has subido de nivel (#268): un aviso en la web, sin email, que sale al cargar
 * la siguiente página («Ahora eres Liberador») y se borra al verlo.
 */
class LevelReached extends Notification
{
    public function __construct(public readonly Level $level) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{level: string} */
    public function toArray(object $notifiable): array
    {
        return ['level' => $this->level->value];
    }
}
