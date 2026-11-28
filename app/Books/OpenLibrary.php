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
        $clave = 'openlibrary:'.$isbn13;

        /** @var array{title: string, author: string, language: string|null, cover_url: string|null}|false|null $enCache */
        $enCache = Cache::get($clave);
        if ($enCache !== null) {
            return $enCache;
        }

        $resultado = $this->request($isbn13);

        // Los fallos de red no se guardan: la próxima vez se vuelve a probar
        if ($resultado !== null) {
            Cache::put($clave, $resultado, now()->addDays(self::CACHE_DAYS));
        }

        return $resultado;
    }

    /**
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}|false|null
     */
    private function request(string $isbn13): array|false|null
    {
        try {
            $respuesta = Http::withUserAgent((string) config('zbooks.open_library.user_agent'))
                ->timeout(4)
                ->acceptJson()
                ->get((string) config('zbooks.open_library.url'), ['bibkeys' => 'ISBN:'.$isbn13, 'format' => 'json', 'jscmd' => 'details']);
        } catch (Throwable) {
            return null;
        }

        if (! $respuesta->successful()) {
            return null;
        }

        $detalles = $respuesta->json('ISBN:'.$isbn13.'.details');

        return is_array($detalles) && isset($detalles['title']) ? self::parse($detalles) : false;
    }

    /**
     * @param  array<string, mixed>  $detalles
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}
     */
    private static function parse(array $detalles): array
    {
        $autores = array_column(is_array($detalles['authors'] ?? null) ? $detalles['authors'] : [], 'name');
        $idioma = basename((string) data_get($detalles, 'languages.0.key', ''));
        $portada = data_get($detalles, 'covers.0');

        return [
            'title' => TextCase::title((string) $detalles['title']),
            'author' => implode(', ', array_map(TextCase::author(...), $autores ?: [(string) ($detalles['by_statement'] ?? '')])),
            'language' => self::LANGUAGES[$idioma] ?? null,
            'cover_url' => is_int($portada) && $portada > 0 ? "https://covers.openlibrary.org/b/id/{$portada}-M.jpg" : null,
        ];
    }
}
