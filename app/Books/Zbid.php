<?php

namespace App\Books;

use Stringable;

/**
 * ZBID, el código de cada ejemplar (ADR-0015): 8 caracteres aleatorios en
 * Base32 de Crockford (Good for learning: un alfabeto pensado para que lo escriban personas), sin I, L, O ni U para que no se confundan al escribirlo.
 * Se guarda sin guion y se muestra como XXXX-XXXX. Los nuevos, con ZbidGenerator.
 */
readonly class Zbid implements Stringable
{
    public const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public const LENGTH = 8;

    public function __construct(public string $value) {}

    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Lee un ZBID escrito por una persona: sin distinguir mayúsculas, sin guiones
     * ni espacios, y con O como 0 e I o L como 1. Devuelve null si no lo es.
     */
    public static function fromInput(string $input): ?self
    {
        $value = strtr(strtoupper((string) preg_replace('/[\s-]+/', '', $input)), ['O' => '0', 'I' => '1', 'L' => '1']);

        if (strlen($value) !== self::LENGTH || strspn($value, self::ALPHABET) !== self::LENGTH) {
            return null;
        }

        return new self($value);
    }

    public function formatted(): string
    {
        return substr($this->value, 0, 4).'-'.substr($this->value, 4);
    }
}
