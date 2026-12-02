<?php

namespace App\Images;

use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Lo común a las fotos que suben los miembros (avatar #17, reseña #226): leerla
 * derecha y guardarla como WebP. Con GD, sin dependencias nuevas.
 *
 * Volver a codificar la imagen también descarta lo que traiga el fichero
 * además de los píxeles (metadatos EXIF con la ubicación, por ejemplo).
 */
class UploadedImage
{
    private const QUALITY = 85;

    /** Giro según la etiqueta Orientation del EXIF */
    private const ROTATION = [3 => 180, 6 => -90, 8 => 90];

    /**
     * La imagen, ya girada como se hizo la foto
     *
     * @throws UnreadableImage si GD no puede leerla
     */
    public static function read(UploadedFile $file): GdImage
    {
        // GD avisa con warnings antes de devolver false: el error es la excepción de abajo
        set_error_handler(static fn (): bool => true);
        $image = imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        restore_error_handler();

        if ($image === false) {
            throw new UnreadableImage('The uploaded file is not a readable image.');
        }

        return self::orient($image, $file);
    }

    /**
     * @return string Bytes de la imagen WebP
     */
    public static function webp(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, self::QUALITY);

        return (string) ob_get_clean();
    }

    /** Un lienzo vacío que conserva la transparencia de un PNG o un WebP */
    public static function canvas(int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        return $canvas;
    }

    /**
     * Las fotos del móvil guardan el giro en el EXIF en vez de en los píxeles.
     */
    private static function orient(GdImage $image, UploadedFile $file): GdImage
    {
        $degrees = self::ROTATION[self::exifOrientation($file)] ?? 0;
        $rotated = $degrees === 0 ? false : imagerotate($image, $degrees, 0);

        return $rotated === false ? $image : $rotated;
    }

    private static function exifOrientation(UploadedFile $file): int
    {
        if ($file->getMimeType() !== 'image/jpeg') {
            return 1;
        }

        // Un JPEG sin EXIF o con el EXIF roto no es un error: se deja como está
        set_error_handler(static fn (): bool => true);
        $exif = exif_read_data($file->getRealPath());
        restore_error_handler();

        return is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    }
}
