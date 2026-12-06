<?php

namespace App\Actions\Moderation;

use App\Models\Book;
use App\Models\DetailsReport;
use App\Models\User;

/**
 * Reportar un error en los datos de un libro (#291, H2), con o sin ISBN, también quien
 * lo registró. Uno por persona y ejemplar: repetirlo cambia el texto y, si un moderador
 * ya lo había revisado, vuelve a estar pendiente. No oculta nada.
 */
class ReportBookDetails
{
    public function report(User $user, Book $book, string $body): DetailsReport
    {
        // Good for learning: con el índice único (book_id, user_id), updateOrCreate nunca
        // duplica filas: busca por el primer array y actualiza con el segundo.
        return DetailsReport::query()->updateOrCreate(
            ['book_id' => $book->id, 'user_id' => $user->id],
            ['body' => trim($body), 'resolved_at' => null],
        );
    }
}
