<?php

namespace App\Users;

use App\Images\UploadedImage;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Avatar de un miembro (#17): recorta la foto al cuadrado central, la reduce a
 * 256 px y la guarda como WebP, sin EXIF (UploadedImage).
 */
class AvatarImage
{
    public const SIZE = 256;

    /**
     * @return string Bytes de la imagen WebP
     */
    public static function fromUpload(UploadedFile $file): string
    {
        return UploadedImage::webp(self::square(UploadedImage::read($file)));
    }

    /**
     * El cuadrado central de la imagen, reducido a SIZE × SIZE.
     */
    private static function square(GdImage $original): GdImage
    {
        $side = min(imagesx($original), imagesy($original));

        $avatar = UploadedImage::canvas(self::SIZE, self::SIZE);
        imagecopyresampled(
            $avatar,
            $original,
            0,
            0,
            intdiv(imagesx($original) - $side, 2),
            intdiv(imagesy($original) - $side, 2),
            self::SIZE,
            self::SIZE,
            $side,
            $side,
        );

        return $avatar;
    }
}
