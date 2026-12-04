<?php

namespace App\Books;

/**
 * Lo que han provocado los libros de alguien (#270): a cuántos lectores han llegado,
 * cuántos km han viajado entre todos y cuántos siguen en circulación. Solo números,
 * nunca qué libros ni dónde (ADR-0010).
 */
readonly class Impact
{
    public function __construct(
        public int $readers,
        public float $km,
        public int $inCirculation,
        // Alguna parada es de solo la ciudad: los km son aproximados, como en el viaje de cada libro
        public bool $approximate = false,
        // Personas distintas a las que les han servido sus reseñas que se ven (#271)
        public int $helped = 0,
    ) {}

    /** «1.240 km» o «≈ 1.240 km», como el viaje de la ficha */
    public function kmLabel(): string
    {
        return Journey::kmLabel($this->km, $this->approximate);
    }
}
