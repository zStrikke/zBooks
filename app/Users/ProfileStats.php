<?php

namespace App\Users;

use App\Models\Book;
use App\Models\User;

/**
 * Cifras del perfil (#16). Solo números, nunca qué libros (ADR-0010).
 *
 * Registrados cuenta desde la #109; liberados y capturados llegan con la v0.4.0
 * (#21): hasta entonces son 0, que es su valor real.
 */
readonly class ProfileStats
{
    public function __construct(
        public int $registered,
        public int $released,
        public int $caught,
    ) {}

    public static function for(User $user): self
    {
        $registered = Book::withTrashed()->where('registered_by', $user->id)->count();

        return new self(registered: $registered, released: 0, caught: 0);
    }
}
