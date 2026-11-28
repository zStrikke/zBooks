<?php

namespace App\Enums;

/**
 * Estado del ejemplar (diagrama 03). En la v0.3.0 solo existe `OnShelf`; el
 * resto llega con el ciclo del libro (v0.4.0).
 */
enum BookStatus: string
{
    case OnShelf = 'on_shelf';
    case Released = 'released';
    case Caught = 'caught';
    case Lost = 'lost';
    case Archived = 'archived';

    /** Cómo lo ve cualquiera en la ficha pública: nunca quién lo tiene (ADR-0010) */
    public function publicLabel(): string
    {
        return match ($this) {
            self::OnShelf => __('On a member\'s shelf'),
            self::Released => __('Released, waiting to be found'),
            self::Caught => __('Found by someone'),
            self::Lost => __('Lost'),
            self::Archived => __('Retired'),
        };
    }

    /** Cómo se ve en la ficha y en Mis libros, desde el punto de vista del poseedor */
    public function label(): string
    {
        return match ($this) {
            self::OnShelf => __('On your shelf'),
            self::Released => __('Released'),
            self::Caught => __('Caught by a guest'),
            self::Lost => __('Lost'),
            self::Archived => __('Archived'),
        };
    }
}
