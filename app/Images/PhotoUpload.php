<?php

namespace App\Images;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Guardar la foto que sube un miembro (reseña #226, diario #217) en el disco privado:
 * reducida y en WebP (Photo). Se guarda antes de la transacción, que es lo lento, y
 * quien la guarda la descarta si lo demás falla.
 */
class PhotoUpload
{
    /** Privado: cada foto se sirve por PhotoController, solo mientras su contenido se ve */
    public const DISK = 'local';

    /**
     * @return string|null La ruta en el disco, o null sin foto
     *
     * @throws ValidationException si GD no puede leerla (en el campo `photo`)
     */
    public static function store(?UploadedFile $file, string $folder): ?string
    {
        if ($file === null) {
            return null;
        }

        try {
            $photo = Photo::fromUpload($file);
        } catch (UnreadableImage) {
            throw ValidationException::withMessages(['photo' => __('This photo cannot be read. Try another one.')]);
        }

        $path = $folder.'/'.Str::random(40).'.webp';
        Storage::disk(self::DISK)->put($path, $photo);

        return $path;
    }

    public static function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
