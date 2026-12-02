<?php

namespace App\Enums;

/**
 * Tipo de entrada del diario del ejemplar. Cada cambio de estado deja una
 * (diagrama 03). `Archived` y `Lost` son las marcas finales «Retirado» (#224) y
 * «Perdido» (#225), sin autor visible (ADR-0010).
 */
enum JournalEntryType: string
{
    case Registered = 'registered';
    case Released = 'released';
    case Caught = 'caught';
    case Archived = 'archived';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Registered => __('Registered'),
            self::Released => __('Released'),
            self::Caught => __('Caught'),
            self::Archived => __('Retired'),
            self::Lost => __('Lost'),
        };
    }

    /** Las marcas finales: cierran el diario hasta que alguien lo capture o lo vuelva a liberar, y van sin autor */
    public function isFinalMark(): bool
    {
        return in_array($this, [self::Archived, self::Lost], true);
    }
}
