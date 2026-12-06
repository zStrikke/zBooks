<?php

namespace App\Http;

use App\Models\Book;

/**
 * A qué página volver tras reportar desde una ficha (#339): a la de donde venía, en el
 * contenido (el ancla), si es una página de ese libro en zBooks (su ficha o su viaje,
 * pública o por ZBID); si no, a su ficha pública.
 *
 * Why this way: url()->previous() lee la cabecera Referer, que la manda el navegador.
 * Puede ser de otro sitio, solo el dominio (Referrer-Policy: origin) o faltar, y entonces
 * Laravel da la última página de la sesión, quizá otro libro. Redirigir sin mirar sacaría
 * al usuario de zBooks, o el aviso saldría donde no está el contenido.
 */
final class BackToPage
{
    public static function url(Book $book, string $anchor): string
    {
        // Sin el ancla que trajera: va la del contenido
        $previous = (string) strtok(url()->previous(), '#');
        $page = self::isPageOf($book, $previous) ? $previous : route('books.public.show', $book->public_id);

        return $page.'#'.$anchor;
    }

    /**
     * Mismo servidor y, en la ruta, el public_id o el ZBID del libro. Se compara el host,
     * no el esquema: tras un proxy que termina el TLS, url('/') sería http y el Referer https.
     */
    private static function isPageOf(Book $book, string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return parse_url($url, PHP_URL_HOST) === request()->getHost()
            && (str_contains($path, '/'.$book->public_id) || str_contains($path, '/'.$book->code()->formatted()));
    }
}
