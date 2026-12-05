<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

/**
 * Qué puede hacer cada miembro con un ejemplar. El poseedor actual lo gestiona
 * (diagrama 03): ver su etiqueta, cambiar su estado, liberarlo. Sus datos los
 * corrige quien lo registró, y solo en los primeros minutos (#291, ADR-0024).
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

    /** Corregir sus datos (#291): quien lo registró, en los 5 minutos siguientes */
    public function correct(User $user, Book $book): bool
    {
        return $book->isCorrectableBy($user);
    }

    /** Entrar en «Corregir datos» o «Cambiar el estado»: quien pueda una de las dos */
    public function edit(User $user, Book $book): bool
    {
        return $this->correct($user, $book) || $this->manage($user, $book);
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
