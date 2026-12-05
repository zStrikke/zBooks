<?php

namespace App\Models\Concerns;

/**
 * Unos minutos para corregir lo recién creado (reseñas, #109; datos del libro, #291),
 * contados desde created_at. Quien la usa define EDIT_MINUTES.
 *
 * Good for learning: una constante en un trait no se puede sobrescribir desde la
 * clase, así que la pone cada modelo y el trait la lee con static::.
 */
trait HasEditWindow
{
    /** ¿Aún está en los minutos para corregirlo? */
    public function isWithinEditWindow(): bool
    {
        return $this->created_at !== null && $this->created_at->gt(now()->subMinutes(static::EDIT_MINUTES));
    }

    /** Minutos que quedan para corregirlo (redondeando hacia arriba) */
    public function minutesLeftToEdit(): int
    {
        if ($this->created_at === null) {
            return 0;
        }

        $seconds = now()->diffInSeconds($this->created_at->addMinutes(static::EDIT_MINUTES), false);

        return max(0, (int) ceil($seconds / 60));
    }
}
