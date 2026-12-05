<?php

namespace App\Actions\Books;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Editar un libro (#110, #291, ADR-0024). El ZBID no cambia nunca.
 *
 * Cada dato tiene una única fuente de verdad: con ISBN, el título, el autor y el
 * idioma son los de la API y no se tocan; sin ISBN, los corrige quien lo registró
 * en los primeros minutos, igual que la nota (que es del ejemplar). El estado lo
 * cambia quien lo tiene, siempre.
 */
class UpdateBook
{
    private const WORK_FIELDS = ['title', 'author', 'language'];

    /**
     * @param  array{title?: string, author?: string, language?: string|null, condition?: string|null, note?: string|null}  $data  validado (UpdateBookRequest)
     */
    public function update(User $editor, Book $book, array $data): void
    {
        // Why this way: lo que $editor no puede cambiar se descarta aquí aunque llegue;
        // la Form Request ya lo ha dejado fuera, pero la regla de dominio vive en la Action.
        $data = Arr::only($data, self::editableFields($editor, $book));

        DB::transaction(function () use ($editor, $book, $data): void {
            if (Arr::hasAny($data, self::WORK_FIELDS)) {
                $book->work->update([
                    'title' => trim((string) ($data['title'] ?? '')),
                    'author' => trim((string) ($data['author'] ?? '')),
                    'language' => $data['language'] ?? null,
                ]);
            }

            $book->update([
                ...Arr::only($data, ['condition']),
                ...(array_key_exists('note', $data) ? self::note($editor, $book, $data['note']) : []),
            ]);
        });
    }

    /**
     * Lo que $editor puede cambiar ahora de $book
     *
     * @return list<string>
     */
    public static function editableFields(User $editor, Book $book): array
    {
        $correctable = $book->isCorrectableBy($editor);
        $work = $correctable && $book->work->isbn === null ? self::WORK_FIELDS : [];

        return [
            ...$work,
            ...($correctable ? ['note'] : []),
            ...($book->current_holder_id === $editor->id ? ['condition'] : []),
        ];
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
