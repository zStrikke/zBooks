<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Http\UploadedFile;

/**
 * Formularios con una foto opcional en `photo` (reseña #226, diario #217): sus reglas
 * y el campo vacío, que cuenta como «sin foto».
 */
trait AcceptsPhoto
{
    public const PHOTO_MAX_KB = 5120;

    /**
     * Como el avatar, con tope de dimensiones para no agotar la memoria al leerla
     *
     * @return list<string>
     */
    public static function photoRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::PHOTO_MAX_KB, 'dimensions:max_width=6000,max_height=6000'];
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
}
