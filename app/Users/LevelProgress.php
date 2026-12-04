<?php

namespace App\Users;

use App\Enums\Level;
use App\Models\User;

/**
 * Dónde está alguien en la escalera de niveles (#82): su nivel (el más alto
 * alcanzado, #268), sus puntos, el siguiente y cuánto lleva hacia él, de 0 a 100.
 * Como en la maqueta («62 / 120 puntos»): la barra es puntos / umbral del siguiente,
 * desde 0, no desde el umbral del nivel actual.
 */
readonly class LevelProgress
{
    public function __construct(
        public Level $level,
        public int $points,
        public ?Level $next,
        public int $percent,
    ) {}

    public static function for(User $user): self
    {
        $level = $user->level;
        $next = $level->next();
        $percent = $next === null ? 100 : (int) round($user->points_total * 100 / max(1, $next->threshold()));

        return new self($level, $user->points_total, $next, max(0, min(100, $percent)));
    }
}
