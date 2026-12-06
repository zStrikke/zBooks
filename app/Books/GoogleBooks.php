<?php

namespace App\Books;

use App\Models\Work;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * El BookLookup de Google Books (#328, ADR-0025): el respaldo de Open Library, que tiene
 * menos libros en español. Funciona sin clave, con un límite diario por IP; con
 * GOOGLE_BOOKS_KEY, el límite es el de esa clave. Con caché, como Open Library.
 * https://developers.google.com/books/docs/v1/using
 */
class GoogleBooks implements BookLookup
{
    use RemembersLookups;

    /** Segundos: es el respaldo, y su espera se suma a la de Open Library (ADR-0025) */
    private const TIMEOUT = 3;

    /** Tras un 429 (sin clave, la cuota diaria por IP), una hora sin preguntar */
    private const PAUSE = 'googlebooks:pause';

    private const PAUSE_MINUTES = 60;

    public function lookup(string $isbn13): array|false|null
    {
        // Why this way: con la cuota agotada, cada búsqueda esperaría a Google para nada
        // (también al rellenar la portada que le falta a Open Library, #338)
        if (Cache::has(self::PAUSE)) {
            return null;
        }

        return $this->remember('googlebooks:'.$isbn13, fn () => $this->request($isbn13));
    }

    /**
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}|false|null
     */
    private function request(string $isbn13): array|false|null
    {
        try {
            $response = Http::withUserAgent((string) config('zbooks.google_books.user_agent'))
                ->timeout(self::TIMEOUT)
                ->acceptJson()
                ->get((string) config('zbooks.google_books.url'), array_filter([
                    'q' => 'isbn:'.$isbn13,
                    'key' => config('zbooks.google_books.key') ?: null,
                ]));
        } catch (ConnectionException) {
            return null;
        }

        // Un 429 (límite diario sin clave) es «no responde», no «no lo tiene»
        if ($response->status() === 429) {
            Cache::put(self::PAUSE, true, now()->addMinutes(self::PAUSE_MINUTES));
        }
        if (! $response->successful()) {
            return null;
        }

        $volume = self::volumeWithIsbn($response->json('items'), $isbn13);

        return $volume !== null ? self::parse($volume) : false;
    }

    /**
     * El primer resultado que de verdad tiene ese ISBN: la búsqueda es de texto y puede
     * devolver otra edición u otro libro, que mandaría sobre lo escrito al registrar.
     *
     * @return array<string, mixed>|null
     */
    private static function volumeWithIsbn(mixed $items, string $isbn13): ?array
    {
        foreach (is_array($items) ? $items : [] as $item) {
            $volume = is_array($item) ? ($item['volumeInfo'] ?? null) : null;
            $isbns = array_map(fn ($id) => Isbn::normalize((string) data_get($id, 'identifier', '')), (array) data_get($volume, 'industryIdentifiers', []));

            if (is_array($volume) && isset($volume['title']) && in_array($isbn13, $isbns, true)) {
                return $volume;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $volume
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}
     */
    private static function parse(array $volume): array
    {
        $authors = is_array($volume['authors'] ?? null) ? array_map(strval(...), $volume['authors']) : [];
        $language = (string) ($volume['language'] ?? '');
        $cover = data_get($volume, 'imageLinks.thumbnail');

        return [
            'title' => TextCase::title((string) $volume['title']),
            'author' => implode(', ', array_map(TextCase::author(...), $authors)),
            'language' => in_array($language, Work::LANGUAGES, true) ? $language : null,
            // Google la da en http: en una página https, el navegador la bloquearía
            'cover_url' => is_string($cover) ? preg_replace('#^http://#', 'https://', $cover) : null,
        ];
    }
}
