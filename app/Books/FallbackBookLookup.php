<?php

namespace App\Books;

/**
 * Un BookLookup que pregunta a uno y, si no tiene el libro (o no responde), al siguiente
 * (#328, ADR-0025): Open Library y, de respaldo, Google Books. Se encadenan en
 * AdapterServiceProvider según `zbooks.book_lookup`.
 *
 * Good for learning: es el patrón «composite». Cumple el mismo contrato que los que
 * envuelve, así que RegisterBook no sabe si pregunta a uno o a varios.
 */
final class FallbackBookLookup implements BookLookup
{
    public function __construct(private BookLookup $first, private BookLookup $fallback) {}

    public function lookup(string $isbn13): array|false|null
    {
        $first = $this->first->lookup($isbn13);
        if (is_array($first)) {
            return $first;
        }

        $fallback = $this->fallback->lookup($isbn13);

        // Sin datos: «no existe» solo si los dos lo dicen; si alguno no respondió, quizá sí
        return match (true) {
            is_array($fallback) => $fallback,
            $first === false && $fallback === false => false,
            default => null,
        };
    }
}
