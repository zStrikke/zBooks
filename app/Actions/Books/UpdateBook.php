<?php

namespace App\Actions\Books;

use App\Models\Book;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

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
     * @param  array<string, mixed>  $input
     */
    public function update(Book $book, array $input): void
    {
        $canEditWork = self::canEditWork($book);

        /** @var array{title?: string, author?: string, language?: string|null, condition?: string|null, note?: string|null} $data */
        $data = Validator::make($input, self::rules($canEditWork))->validate();

        DB::transaction(function () use ($book, $data, $canEditWork): void {
            if ($canEditWork) {
                $book->work->update([
                    'title' => trim((string) ($data['title'] ?? '')),
                    'author' => trim((string) ($data['author'] ?? '')),
                    'language' => $data['language'] ?? null,
                ]);
            }

            $book->update([
                'condition' => $data['condition'] ?? null,
                'note' => $data['note'] ?? null,
            ]);
        });
    }

    /** Los datos de la obra solo se corrigen si no tiene ISBN (entonces es solo de este ejemplar) */
    public static function canEditWork(Book $book): bool
    {
        return $book->work->isbn === null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(bool $canEditWork = true): array
    {
        $rules = Arr::except(RegisterBook::rules(), ['isbn']);

        return $canEditWork ? $rules : Arr::only($rules, ['condition', 'note']);
    }
}
