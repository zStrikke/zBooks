<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

/**
 * Qué puede hacer cada miembro con un ejemplar. Solo el poseedor actual lo
 * gestiona (diagrama 03): ver su etiqueta, corregirlo, liberarlo.
 */
class BookPolicy
{
    public function manage(User $user, Book $book): bool
    {
        return $book->current_holder_id === $user->id;
    }
}
