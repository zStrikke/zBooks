<?php

namespace App\Enums;

/**
 * Qué se sabe del sitio de una entrada del diario (ADR-0018): el punto exacto
 * (al liberar, o si quien captura lo marca) o solo la ciudad.
 */
enum LocationKind: string
{
    case Point = 'point';
    case City = 'city';
}
