<?php

namespace App\Books;

use App\Models\Book;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR de la etiqueta (#32): lleva a la URL corta /c/{ZBID}, que no cambia aunque
 * cambie la ficha. Corrección de errores M (un 15 %), para que se lea aunque la
 * etiqueta esté gastada. Se genera al vuelo como SVG; no se guarda en disco.
 */
class LabelQr
{
    public static function url(Book $book): string
    {
        return route('books.short', $book->zbid);
    }

    /** SVG sin prólogo XML, listo para incrustar en el HTML; se escala con CSS */
    public static function svg(string $content): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(256, 0), new SvgImageBackEnd));
        $svg = $writer->writeString($content, Encoder::DEFAULT_BYTE_MODE_ENCODING, ErrorCorrectionLevel::M());

        return trim((string) preg_replace('/^<\?xml[^>]*>\s*/', '', $svg));
    }
}
