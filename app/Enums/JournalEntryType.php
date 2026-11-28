<?php

namespace App\Enums;

/**
 * Tipo de entrada del diario del ejemplar. Cada cambio de estado deja una
 * (diagrama 03).
 */
enum JournalEntryType: string
{
    case Registered = 'registered';
    case Released = 'released';
    case Caught = 'caught';

    public function label(): string
    {
        return match ($this) {
            self::Registered => __('Registered'),
            self::Released => __('Released'),
            self::Caught => __('Caught'),
        };
    }
}
