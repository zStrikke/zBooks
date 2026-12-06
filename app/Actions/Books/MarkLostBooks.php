<?php

namespace App\Actions\Books;

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Perdido a los 12 meses (#225, ADR-0010): un libro liberado o en manos de un
 * invitado sin entradas nuevas en el diario en 12 meses pasa a `lost`, y el diario
 * termina con la marca «Perdido», sin autor. En la estantería de un usuario nunca
 * se pierde. Si alguien lo encuentra, lo captura igual (CaptureBook).
 *
 * La ejecuta cada día la tarea programada (`zbooks:mark-lost`). Es idempotente:
 * un libro perdido ya no es candidato.
 */
class MarkLostBooks
{
    public const AFTER_MONTHS = 12;

    /** Los estados en que nadie conocido lo tiene: si no hay noticias, se ha perdido */
    private const UNHELD = [BookStatus::Released, BookStatus::Caught];

    /** @return int cuántos libros ha dado por perdidos */
    public function markLost(): int
    {
        $lost = 0;
        // Good for learning: chunkById pagina por id (WHERE id > último) y no con OFFSET, como
        // chunk(). Si las filas cambian mientras se recorren (aquí dejan de ser candidatas),
        // con OFFSET se saltarían algunas; por id, no.
        self::quiet()->select('id')->chunkById(500, function ($books) use (&$lost): void {
            foreach ($books as $book) {
                $lost += (int) $this->lose($book->id);
            }
        });

        return $lost;
    }

    /**
     * Why this way: uno a uno y con el libro bloqueado: una captura a la vez no puede pisarlo. Se
     * bloquea primero y se comprueba después, en consultas nuevas: si el bloqueo tuvo
     * que esperar a una captura, PostgreSQL solo revisaría la fila del libro, no el
     * diario, y no vería la entrada «capturado» recién guardada.
     */
    private function lose(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            Book::query()->lockForUpdate()->find($id);
            $book = self::quiet()->find($id);
            if ($book === null) {
                return false;
            }

            $book->journalEntries()->create(['type' => JournalEntryType::Lost]);
            $book->forceFill(['status' => BookStatus::Lost])->save();

            return true;
        });
    }

    /**
     * Los libros sin poseedor y sin entradas en el diario en los últimos 12 meses.
     *
     * @return Builder<Book>
     */
    private static function quiet(): Builder
    {
        return Book::query()
            ->whereIn('status', self::UNHELD)
            ->whereDoesntHave('journalEntries', fn (Builder $q) => $q->where('created_at', '>=', now()->subMonths(self::AFTER_MONTHS)));
    }
}
