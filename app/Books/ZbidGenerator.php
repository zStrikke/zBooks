<?php

namespace App\Books;

use Closure;
use RuntimeException;

/**
 * Genera ZBID nuevos (ADR-0015). Why this way: son aleatorios a propósito, con random_int
 * (criptográficamente seguro, a diferencia de rand o mt_rand):
 * solo los conoce quien tiene el libro en la mano, y eso frena el spam en la
 * captura sin cuenta. Nunca secuenciales ni derivados del id.
 */
class ZbidGenerator
{
    /** Con 32⁸ códigos posibles, cinco colisiones seguidas indican un fallo, no mala suerte */
    public const MAX_ATTEMPTS = 5;

    /** @var Closure(int): int */
    private Closure $random;

    /**
     * Good for learning: el azar entra como dependencia (un closure) para que los tests
     * puedan fijarlo y provocar colisiones, sin mocks ni funciones globales.
     *
     * @param  Closure(int): int|null  $random  entero entre 0 y el máximo dado; solo para fijar el azar en los tests
     */
    public function __construct(?Closure $random = null)
    {
        $this->random = $random ?? static fn (int $max): int => random_int(0, $max);
    }

    /**
     * @param  Closure(string): bool  $isTaken  dice si el código ya existe (en la #108, un índice único en books.zbid)
     */
    public function generate(Closure $isTaken): Zbid
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $value = $this->randomValue();

            if (! $isTaken($value)) {
                return new Zbid($value);
            }
        }

        throw new RuntimeException('No se ha podido generar un ZBID libre tras '.self::MAX_ATTEMPTS.' intentos.');
    }

    private function randomValue(): string
    {
        $value = '';

        for ($i = 0; $i < Zbid::LENGTH; $i++) {
            $value .= Zbid::ALPHABET[($this->random)(strlen(Zbid::ALPHABET) - 1)];
        }

        return $value;
    }
}
