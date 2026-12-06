<?php

namespace App\Books;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * El BookLookup de Open Library (#111, ADR-0025), siempre desde el servidor:
 * con un User-Agent que nos identifica, un tiempo de espera corto y caché, como
 * Nominatim (ADR-0014). Es opcional: si no responde, se registra a mano.
 * https://openlibrary.org/dev/docs/api/books
 */
class OpenLibrary implements BookLookup
{
    use RemembersLookups;

    /** Códigos de idioma de Open Library (MARC) → los de Work::LANGUAGES */
    private const LANGUAGES = [
        'spa' => 'es', 'cat' => 'ca', 'baq' => 'eu', 'eus' => 'eu', 'glg' => 'gl', 'eng' => 'en',
        'fre' => 'fr', 'fra' => 'fr', 'por' => 'pt', 'ita' => 'it', 'ger' => 'de', 'deu' => 'de',
    ];

    public function lookup(string $isbn13): array|false|null
    {
        return $this->remember('openlibrary:'.$isbn13, fn () => $this->request($isbn13));
    }

    /**
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}|false|null
     */
    private function request(string $isbn13): array|false|null
    {
        try {
            $response = Http::withUserAgent((string) config('zbooks.open_library.user_agent'))
                ->timeout(3)
                ->acceptJson()
                ->get((string) config('zbooks.open_library.url'), ['bibkeys' => 'ISBN:'.$isbn13, 'format' => 'json', 'jscmd' => 'details']);
        } catch (ConnectionException) {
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
