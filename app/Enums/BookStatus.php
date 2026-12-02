<?php

namespace App\Enums;

/**
 * Estado del ejemplar (diagrama 03): dice quién lo tiene; qué pasó y dónde lo
 * guarda el diario (ADR-0018). `Archived` es un libro retirado (#224) y `Lost`,
 * uno sin noticias en 12 meses (#225).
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
            self::Caught => __('In a reader\'s hands'),
            self::Lost => __('Lost'),
            self::Archived => __('Retired'),
        };
    }

    /** Cómo se ve en la ficha y en Mis libros, desde el punto de vista del poseedor */
    public function label(): string
    {
        return match ($this) {
            self::OnShelf => __('On your shelf'),
            self::Released => __('Travelling'),
            self::Caught => __('Caught by a guest'),
            self::Lost => __('Lost'),
            self::Archived => __('Retired'),
        };
    }
}
