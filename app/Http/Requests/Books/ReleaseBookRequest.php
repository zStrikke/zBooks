<?php

namespace App\Http\Requests\Books;

use App\Actions\Books\ReleaseBook;
use App\Rules\NoLinks;

/**
 * Liberar (#129): solo su poseedor. El punto exacto, el nombre del sitio y una
 * pista opcional, sin enlaces.
 */
class ReleaseBookRequest extends BookRequest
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
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'place_name' => ['required', 'string', 'max:'.ReleaseBook::PLACE_MAX, new NoLinks],
            'hint' => ['nullable', 'string', 'max:'.ReleaseBook::HINT_MAX, new NoLinks],
        ];
    }
}
