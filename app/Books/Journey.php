<?php

namespace App\Books;

/**
 * El viaje de un libro (#170, ADR-0018): sus paradas en orden, la línea que une
 * las que tienen sitio y los km en línea recta. Si el libro está en una
 * estantería, acaba en la última parada conocida: nunca dice dónde está ahora.
 */
readonly class Journey
{
    /**
     * @param  list<JourneyStop>  $stops
     * @param  list<array{0: float, 1: float}>  $line  [latitud, longitud] de las paradas con sitio
     */
    public function __construct(
        public array $stops,
        public array $line,
        public ?float $km,
        /** Alguna parada de la línea es de solo la ciudad: los km se leen como «≈» */
        public bool $approximate,
        /** Ahora lo tiene alguien en su estantería */
        public bool $withReader,
    ) {}

    public function hasStarted(): bool
    {
        return $this->stops !== [];
    }

    public function isWithReader(): bool
    {
        return $this->withReader && $this->hasStarted();
    }
}
