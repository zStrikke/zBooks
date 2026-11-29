<?php

namespace App\Http\Requests\Books;

use App\Books\Zbid;
use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de los formularios sobre un ejemplar (/b/{zbid}/…): busca el libro antes
 * de validar, para que un ZBID que no existe dé 404 y no errores de validación.
 */
abstract class BookRequest extends FormRequest
{
    private ?Book $book = null;

    /** El ejemplar del ZBID de la ruta, escrito como sea, o 404 */
    public function book(): Book
    {
        return $this->book ??= Book::with('work')
            ->where('zbid', Zbid::fromInput((string) $this->route('zbid'))?->value)
            ->firstOrFail();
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
