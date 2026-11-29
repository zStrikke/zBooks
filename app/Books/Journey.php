<?php

namespace App\Books;

use Illuminate\Support\Number;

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

    /** «≈ 173 km», «2,4 km»: sin decimales a partir de 10 km */
    public static function kmLabel(float $km, bool $approximate): string
    {
        $value = Number::format($km, maxPrecision: $km < 10 ? 1 : 0, locale: app()->getLocale());

        return ($approximate ? '≈ ' : '').$value.' km';
    }

    /** El total, o null si aún no hay km */
    public function totalLabel(): ?string
    {
        return $this->km === null ? null : self::kmLabel($this->km, $this->approximate);
    }

    public function hasStarted(): bool
    {
        return $this->stops !== [];
    }

    public function isWithReader(): bool
    {
        return $this->withReader && $this->hasStarted();
    }
}
