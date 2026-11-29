<?php

namespace App\Books;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Datos de un libro por su ISBN en Open Library (#111), siempre desde el servidor:
 * con un User-Agent que nos identifica, un tiempo de espera corto y caché, como
 * Nominatim (ADR-0014). Es opcional: si no responde, se registra a mano.
 * https://openlibrary.org/dev/docs/api/books
 */
class OpenLibrary
{
    private const CACHE_DAYS = 7;

    /** Códigos de idioma de Open Library (MARC) → los de Work::LANGUAGES */
    private const LANGUAGES = [
        'spa' => 'es', 'cat' => 'ca', 'baq' => 'eu', 'eus' => 'eu', 'glg' => 'gl', 'eng' => 'en',
        'fre' => 'fr', 'fra' => 'fr', 'por' => 'pt', 'ita' => 'it', 'ger' => 'de', 'deu' => 'de',
    ];

    /**
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}|false|null
     *                                                                                                        datos si lo encuentra, false si no existe, null si Open Library no responde
     */
    public function lookup(string $isbn13): array|false|null
    {
        $key = 'openlibrary:'.$isbn13;

        /** @var array{title: string, author: string, language: string|null, cover_url: string|null}|false|null $cached */
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached;
        }

        $result = $this->request($isbn13);

        // Los fallos de red no se guardan: la próxima vez se vuelve a probar
        if ($result !== null) {
            Cache::put($key, $result, now()->addDays(self::CACHE_DAYS));
        }

        return $result;
    }

    /**
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}|false|null
     */
    private function request(string $isbn13): array|false|null
    {
        try {
            $response = Http::withUserAgent((string) config('zbooks.open_library.user_agent'))
                ->timeout(4)
                ->acceptJson()
                ->get((string) config('zbooks.open_library.url'), ['bibkeys' => 'ISBN:'.$isbn13, 'format' => 'json', 'jscmd' => 'details']);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $details = $response->json('ISBN:'.$isbn13.'.details');

        return is_array($details) && isset($details['title']) ? self::parse($details) : false;
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}
     */
    private static function parse(array $details): array
    {
        $authors = array_column(is_array($details['authors'] ?? null) ? $details['authors'] : [], 'name');
        $language = basename((string) data_get($details, 'languages.0.key', ''));
        $cover = data_get($details, 'covers.0');

        return [
            'title' => TextCase::title((string) $details['title']),
            'author' => implode(', ', array_map(TextCase::author(...), $authors ?: [(string) ($details['by_statement'] ?? '')])),
            'language' => self::LANGUAGES[$language] ?? null,
            'cover_url' => is_int($cover) && $cover > 0 ? "https://covers.openlibrary.org/b/id/{$cover}-M.jpg" : null,
        ];
    }
}
