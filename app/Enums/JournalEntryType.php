<?php

namespace App\Enums;

/**
 * Tipo de entrada del diario del ejemplar. Cada cambio de estado deja una
 * (diagrama 03). `Archived` es la marca final «Retirado» (#224).
 */
enum JournalEntryType: string
{
    case Registered = 'registered';
    case Released = 'released';
    case Caught = 'caught';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Registered => __('Registered'),
            self::Released => __('Released'),
            self::Caught => __('Caught'),
            self::Archived => __('Retired'),
        };
    }
}
