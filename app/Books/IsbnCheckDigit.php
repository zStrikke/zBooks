<?php

namespace App\Books;

/** Dígito de control de un ISBN: el último, que detecta erratas al escribirlo */
class IsbnCheckDigit
{
    /** Para las 12 primeras cifras de un ISBN-13: pesos 1 y 3 alternos, módulo 10 */
    public static function isbn13(string $twelveDigits): string
    {
        $sum = 0;

        foreach (str_split($twelveDigits) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 * 2 + 1);
        }

        return (string) ((10 - $sum % 10) % 10);
    }

    /** Para las 9 primeras cifras de un ISBN-10: pesos de 10 a 2, módulo 11; el 10 se escribe X */
    public static function isbn10(string $nineDigits): string
    {
        $sum = 0;

        foreach (str_split($nineDigits) as $i => $digit) {
            $sum += (int) $digit * (10 - $i);
        }

        $control = (11 - $sum % 11) % 11;

        return $control === 10 ? 'X' : (string) $control;
    }
}
