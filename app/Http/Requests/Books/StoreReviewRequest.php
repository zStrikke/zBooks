<?php

namespace App\Http\Requests\Books;

use App\Http\Requests\Concerns\AcceptsPhoto;
use App\Models\Review;
use App\Rules\NoLinks;

/**
 * Reseñar (#221): solo quien lo tiene en su estantería. Valoración de 1 a 5 y
 * un texto con una longitud mínima, sin enlaces (es público). La foto, opcional
 * (#226); cambiarla o quitarla al corregir, en UpdateReviewRequest (#249).
 */
class StoreReviewRequest extends BookRequest
{
    use AcceptsPhoto;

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
            ...self::reviewRules(),
            'photo' => self::photoRules(),
        ];
    }

    /** Vuelve a las reseñas: el error sale junto al formulario, lejos de lo alto de la ficha */
    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#reviews';
    }

    /**
     * @return array<string, mixed>
     */
    public static function reviewRules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:'.Review::BODY_MIN, 'max:'.Review::BODY_MAX, new NoLinks],
        ];
    }
}
