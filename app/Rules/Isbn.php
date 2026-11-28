<?php

namespace App\Rules;

use App\Books\Isbn as IsbnNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** ISBN-10 o ISBN-13 válido, con o sin guiones (#108). Vacío se acepta: es opcional. */
class Isbn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && trim($value) !== '' && IsbnNumber::normalize($value) === null) {
            $fail('validation.isbn')->translate();
        }
    }
}
