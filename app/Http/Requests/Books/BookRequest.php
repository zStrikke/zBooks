<?php

namespace App\Http\Requests\Books;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de los formularios sobre un ejemplar (/b/{zbid}/…). El route binding de
 * {zbid} ya ha buscado el libro (o dado 404) antes de validar, así que un ZBID que
 * no existe nunca da errores de validación (#195).
 */
abstract class BookRequest extends FormRequest
{
    /** El ejemplar del ZBID de la ruta */
    public function book(): Book
    {
        $book = $this->route('zbid');
        abort_unless($book instanceof Book, 404);

        return $book;
    }

    /**
     * Solo su poseedor: a los demás, 404 como en el resto de la ficha (no se
     * revela que el libro tiene otro dueño).
     */
    protected function holderOnly(): bool
    {
        abort_unless($this->user()?->can('manage', $this->book()) ?? false, 404);

        return true;
    }
}
