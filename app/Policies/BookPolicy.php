<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

/**
 * Qué puede hacer cada miembro con un ejemplar. Solo el poseedor actual lo
 * gestiona (diagrama 03): ver su etiqueta, corregirlo, liberarlo.
 *
 * En el panel (#220), los libros son solo lectura: el contenido se modera con
 * los reportes (#223).
 */
class BookPolicy
{
    public function manage(User $user, Book $book): bool
    {
        return $book->current_holder_id === $user->id;
    }

    /** Retirarlo (#224): quien lo registró, con el libro en su estantería */
    public function retire(User $user, Book $book): bool
    {
        return $book->isRetirableBy($user);
    }

    /** Panel: la lista de libros la ven moderadores y admins */
    public function viewAny(User $user): bool
    {
        return $user->canModerate();
    }

    /** Panel: el detalle de un libro */
    public function view(User $user, Book $book): bool
    {
        return $user->canModerate();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Book $book): bool
    {
        return false;
    }

    public function delete(User $user, Book $book): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
