<?php

namespace App\Enums;

/**
 * Tipo de entrada del diario del ejemplar. Cada cambio de estado deja una
 * (diagrama 03); liberar y capturar llegan en la v0.4.0.
 */
enum JournalEntryType: string
{
    case Registered = 'registered';

    public function label(): string
    {
        return match ($this) {
            self::Registered => __('Registered'),
        };
    }
}
