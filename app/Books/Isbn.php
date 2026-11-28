<?php

namespace App\Books;

/**
 * ISBN de un libro (#108). Se guarda siempre como ISBN-13 sin guiones, para que
 * el mismo libro escrito con ISBN-10 o con guiones sea la misma obra.
 */
class Isbn
{
    /**
     * Devuelve el ISBN-13 sin guiones, o null si lo escrito no es un ISBN válido
     * (10 o 13 cifras, con su dígito de control).
     */
    public static function normalize(string $input): ?string
    {
        $isbn = strtoupper((string) preg_replace('/[\s-]+/', '', $input));

        if (preg_match('/^97[89]\d{10}$/', $isbn) === 1) {
            return IsbnCheckDigit::isbn13(substr($isbn, 0, 12)) === $isbn[12] ? $isbn : null;
        }

        if (preg_match('/^\d{9}[\dX]$/', $isbn) === 1) {
            return IsbnCheckDigit::isbn10(substr($isbn, 0, 9)) === $isbn[9] ? self::to13($isbn) : null;
        }

        return null;
    }

    private static function to13(string $isbn10): string
    {
        $base = '978'.substr($isbn10, 0, 9);

        return $base.IsbnCheckDigit::isbn13($base);
    }
}
