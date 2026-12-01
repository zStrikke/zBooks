<?php

namespace App\Books;

use Illuminate\Support\Number;

/**
 * La valoración media de una obra (#222): suma las reseñas visibles de todos sus
 * ejemplares. Solo existe si hay alguna; sin reseñas no se enseña una media.
 */
readonly class WorkRating
{
    public function __construct(
        public float $average,
        public int $reviews,
        public int $copies,
    ) {}

    /** «4,3», «4,0»: siempre con un decimal */
    public function averageLabel(): string
    {
        return Number::format($this->average, precision: 1, locale: app()->getLocale())
            ?: number_format($this->average, 1, ',', '');
    }

    /** Las estrellas llenas: la media redondeada */
    public function stars(): int
    {
        return (int) round($this->average);
    }
}
