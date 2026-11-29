<?php

namespace App\Http\Requests\Books;

use App\Actions\Books\UpdateBook;
use Illuminate\Support\Arr;

/**
 * Corregir los datos (#110, ADR-0017): solo su poseedor. El ISBN no se corrige
 * nunca; si la obra tiene ISBN, tampoco su título, autor e idioma, y lo que
 * llegue de ellos ni se valida.
 */
class UpdateBookRequest extends BookRequest
{
    public function authorize(): bool
    {
        return $this->holderOnly();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::rulesFor(UpdateBook::canEditWork($this->book()));
    }

    /**
     * @return array<string, mixed>
     */
    public static function rulesFor(bool $canEditWork = true): array
    {
        $rules = Arr::except(StoreBookRequest::bookRules(), ['isbn']);

        return $canEditWork ? $rules : Arr::only($rules, ['condition', 'note']);
    }
}
