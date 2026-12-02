<?php

namespace App\Books;

use App\Images\UploadedImage;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Foto de una reseña (#226): entera, con su proporción, reducida para que el lado
 * largo no pase de MAX_SIDE (una pequeña no se amplía) y en WebP, sin EXIF.
 */
class ReviewPhoto
{
    public const MAX_SIDE = 1200;

    /**
     * @return string Bytes de la imagen WebP
     */
    public static function fromUpload(UploadedFile $file): string
    {
        return UploadedImage::webp(self::shrink(UploadedImage::read($file)));
    }

    private static function shrink(GdImage $original): GdImage
    {
        [$width, $height] = [imagesx($original), imagesy($original)];
        $scale = self::MAX_SIDE / max($width, $height);

        if ($scale >= 1) {
            return $original;
        }

        $photo = UploadedImage::canvas((int) round($width * $scale), (int) round($height * $scale));
        imagecopyresampled($photo, $original, 0, 0, 0, 0, imagesx($photo), imagesy($photo), $width, $height);

        return $photo;
    }
}
