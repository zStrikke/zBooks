<?php

namespace App\Models\Concerns;

use App\Images\PhotoUpload;

/**
 * Una foto opcional (reseña #226, entrada del diario #217) en la columna `photo`.
 * Se ve con su contenido: ni borrado ni oculto (HasReports). Borrarlo definitivamente
 * borra el fichero; el soft delete lo conserva para moderar.
 *
 * @property string|null $photo Ruta en PHOTO_DISK
 */
trait HasPhoto
{
    public const PHOTO_DISK = PhotoUpload::DISK;

    public static function bootHasPhoto(): void
    {
        static::forceDeleted(static fn (self $model) => PhotoUpload::discard($model->photo));
    }

    /** ¿Se enseña su foto? Con su contenido: ni borrado ni oculto */
    public function showsPhoto(): bool
    {
        return $this->photo !== null && ! $this->trashed() && ! $this->isHidden();
    }
}
