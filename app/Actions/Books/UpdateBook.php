<?php

namespace App\Actions\Books;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Corregir los datos de un libro (#110, ADR-0017). El ZBID no cambia nunca.
 *
 * El ISBN manda: si la obra tiene ISBN, su título, autor e idioma son los de esa
 * obra para cada uno de sus ejemplares y aquí no se tocan; solo se corrigen el
 * estado y la nota del ejemplar. Sin ISBN, cada ejemplar tiene su propia obra y
 * se pueden corregir también sus datos.
 */
class UpdateBook
{
    /**
     * @param  array{title?: string, author?: string, language?: string|null, condition?: string|null, note?: string|null}  $data  validado (UpdateBookRequest)
     */
    public function update(User $editor, Book $book, array $data): void
    {
        $canEditWork = self::canEditWork($book);

        DB::transaction(function () use ($editor, $book, $data, $canEditWork): void {
            if ($canEditWork) {
                $book->work->update([
                    'title' => trim((string) ($data['title'] ?? '')),
                    'author' => trim((string) ($data['author'] ?? '')),
                    'language' => $data['language'] ?? null,
                ]);
            }

            $book->update(['condition' => $data['condition'] ?? null, ...self::note($editor, $book, $data['note'] ?? null)]);
        });
    }

    /** Los datos de la obra solo se corrigen si no tiene ISBN (entonces es solo de este ejemplar) */
    public static function canEditWork(Book $book): bool
    {
        return $book->work->isbn === null;
    }

    /**
     * La nota y quién la escribió (#223): si cambia, pasa a ser de quien la reescribe
     *
     * @return array{note: string|null, note_author_id?: int|null}
     */
    private static function note(User $editor, Book $book, ?string $note): array
    {
        if ($note === $book->note) {
            return ['note' => $note];
        }

        return ['note' => $note, 'note_author_id' => $note === null ? null : $editor->id];
    }
}
