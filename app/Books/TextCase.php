<?php

namespace App\Books;

/**
 * Arregla las mayúsculas de lo que llega de Open Library (#111), donde hay títulos
 * y autores escritos todo en minúsculas o todo en mayúsculas. Lo que ya viene
 * con mayúsculas y minúsculas se deja como está: puede llevar nombres propios.
 */
class TextCase
{
    /** Partículas de los nombres que van en minúscula salvo al principio */
    private const PARTICLES = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'i', 'da', 'das', 'do', 'dos', 'di', 'du', 'van', 'von', 'der'];

    /** Títulos: solo la primera letra en mayúscula, como en español (decisión del PO) */
    public static function title(string $text): string
    {
        $text = trim($text);

        if (! self::isFlat($text)) {
            return $text;
        }

        $lower = mb_strtolower($text);

        return mb_strtoupper(mb_substr($lower, 0, 1)).mb_substr($lower, 1);
    }

    /** Autores: cada nombre con su mayúscula; «de», «del», «van»… en minúscula */
    public static function author(string $text): string
    {
        $text = trim($text);

        if (! self::isFlat($text)) {
            return $text;
        }

        $words = explode(' ', mb_convert_case(mb_strtolower($text), MB_CASE_TITLE));

        foreach ($words as $i => $word) {
            $words[$i] = $i > 0 && in_array(mb_strtolower($word), self::PARTICLES, true) ? mb_strtolower($word) : $word;
        }

        return implode(' ', $words);
    }

    /** Todo en minúsculas o todo en mayúsculas (y con alguna letra) */
    private static function isFlat(string $text): bool
    {
        return preg_match('/\p{L}/u', $text) === 1
            && ($text === mb_strtolower($text) || $text === mb_strtoupper($text));
    }
}
