<?php

namespace App\Books;

/**
 * Un BookLookup que pregunta a uno y, si no tiene el libro (o no responde), al siguiente
 * (#328, ADR-0025): Open Library y, de respaldo, Google Books. Si el primero lo tiene sin
 * portada o sin idioma, el siguiente rellena solo eso (#338). Se encadenan en
 * AdapterServiceProvider según `zbooks.book_lookup`.
 *
 * Good for learning: es el patrón «composite». Cumple el mismo contrato que los que
 * envuelve, así que RegisterBook no sabe si pregunta a uno o a varios.
 */
final class FallbackBookLookup implements BookLookup
{
    /** Lo que puede faltar y el respaldo rellena; el título y el autor siempre son del primero */
    private const FILLABLE = ['language', 'cover_url'];

    public function __construct(private BookLookup $first, private BookLookup $fallback) {}

    public function lookup(string $isbn13): array|false|null
    {
        $first = $this->first->lookup($isbn13);
        if (is_array($first)) {
            return self::hasGaps($first) ? $this->fillGaps($first, $isbn13) : $first;
        }

        $fallback = $this->fallback->lookup($isbn13);

        // Sin datos: «no existe» solo si los dos lo dicen; si alguno no respondió, quizá sí
        return match (true) {
            is_array($fallback) => $fallback,
            $first === false && $fallback === false => false,
            default => null,
        };
    }

    /**
     * Rellena con el respaldo solo lo que falta (#338): Open Library suele tener los libros
     * en español sin portada, y Google Books sí la tiene.
     *
     * @param  array{title: string, author: string, language: string|null, cover_url: string|null}  $first
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}
     */
    private function fillGaps(array $first, string $isbn13): array
    {
        $fallback = $this->fallback->lookup($isbn13);
        if (! is_array($fallback)) {
            return $first;
        }

        foreach (self::FILLABLE as $field) {
            $first[$field] ??= $fallback[$field];
        }

        return $first;
    }

    /** @param  array{title: string, author: string, language: string|null, cover_url: string|null}  $result */
    private static function hasGaps(array $result): bool
    {
        return array_any(self::FILLABLE, fn (string $field): bool => $result[$field] === null);
    }
}
