<?php

namespace App\Http\Requests\Books;

/**
 * Retirar (#224): solo quien lo registró y con el libro en su estantería (BookPolicy).
 * No lleva datos: basta con confirmarlo.
 */
class RetireBookRequest extends BookRequest
{
    public function authorize(): bool
    {
        abort_unless($this->user()?->can('retire', $this->book()) ?? false, 404);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
