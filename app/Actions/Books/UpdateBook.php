<?php

namespace App\Actions\Books;

use App\Models\Book;
use App\Models\Work;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Corregir los datos de un libro (#110): título, autor, idioma, estado y nota.
 * El ZBID no cambia nunca. Si la obra la comparten otros ejemplares (mismo ISBN),
 * la corrección no les afecta: este ejemplar pasa a una obra propia, sin ISBN.
 */
class UpdateBook
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function update(Book $book, array $input): void
    {
        /** @var array{title: string, author: string, language?: string|null, condition?: string|null, note?: string|null} $data */
        $data = Validator::make($input, self::rules())->validate();

        DB::transaction(function () use ($book, $data): void {
            $obra = [
                'title' => trim($data['title']),
                'author' => trim($data['author']),
                'language' => $data['language'] ?? null,
            ];

            $book->update([
                'work_id' => $this->work($book, $obra)->id,
                'condition' => $data['condition'] ?? null,
                'note' => $data['note'] ?? null,
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return array_diff_key(RegisterBook::rules(), ['isbn' => true]);
    }

    /**
     * @param  array{title: string, author: string, language: string|null}  $obra
     */
    private function work(Book $book, array $obra): Work
    {
        $work = $book->work;

        if ($work->only(array_keys($obra)) === $obra) {
            return $work;
        }

        if ($work->books()->whereKeyNot($book->id)->exists()) {
            return Work::create([...$obra, 'cover_url' => $work->cover_url]);
        }

        $work->update($obra);

        return $work;
    }
}
