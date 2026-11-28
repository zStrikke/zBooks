<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Textos cortos del ciclo (pista, comentario) sin enlaces (#129, #130): son
 * públicos y los puede escribir cualquiera, así que no sirven para hacer spam.
 */
class NoLinks implements ValidationRule
{
    private const PATTERN = '~(https?://|www\.|\b[a-z0-9-]+\.(com|es|net|org|io|ly|me|info|xyz|link|click|ru|cn)\b)~i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match(self::PATTERN, $value) === 1) {
            $fail('validation.no_links')->translate();
        }
    }
}
