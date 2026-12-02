<?php

namespace App\Http\Requests\Books;

use App\Models\Review;
use App\Rules\NoLinks;
use Illuminate\Http\UploadedFile;

/**
 * Reseñar (#221): solo quien lo tiene en su estantería. Valoración de 1 a 5 y
 * un texto con una longitud mínima, sin enlaces (es público). La foto, opcional
 * (#226), solo al publicarla: corregir no la cambia.
 */
class StoreReviewRequest extends BookRequest
{
    public const PHOTO_MAX_KB = 5120;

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
            // Foto (#226): como el avatar, con tope de dimensiones para no agotar la memoria al leerla
            'photo' => [
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::PHOTO_MAX_KB,
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }

    /**
     * Sin foto. PHP descarta el campo de fichero vacío, pero otros servidores (el de los
     * tests de navegador) lo mandan como un fichero sin nombre, y no pasaría la validación.
     */
    protected function prepareForValidation(): void
    {
        $photo = $this->file('photo');

        if ($photo instanceof UploadedFile && $photo->getClientOriginalName() === '') {
            $this->files->remove('photo');
            $this->convertedFiles = null; // file() ya los había leído: que la validación no vea el viejo
        }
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
