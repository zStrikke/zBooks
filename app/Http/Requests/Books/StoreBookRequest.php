<?php

namespace App\Http\Requests\Books;

use App\Enums\BookCondition;
use App\Models\Book;
use App\Models\Work;
use App\Rules\Isbn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un libro (#108). Las reglas de la obra y del ejemplar las reutiliza
 * corregir (UpdateBookRequest).
 */
class StoreBookRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::bookRules();
    }

    /**
     * @return array<string, mixed>
     */
    public static function bookRules(): array
    {
        return [
            'isbn' => ['nullable', 'string', 'max:20', new Isbn],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'language' => ['nullable', Rule::in(Work::LANGUAGES)],
            'condition' => ['nullable', Rule::enum(BookCondition::class)],
            'note' => ['nullable', 'string', 'max:'.Book::NOTE_MAX],
        ];
    }
}
