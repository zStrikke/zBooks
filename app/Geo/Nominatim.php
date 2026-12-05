<?php

namespace App\Geo;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Buscador de direcciones con Nominatim (OpenStreetMap), siempre desde el
 * servidor para cumplir su política de uso: un User-Agent que nos identifica,
 * como mucho una petición por segundo entre todos y respuestas en caché.
 * https://operations.osmfoundation.org/policies/nominatim/
 */
class Nominatim
{
    private const LIMITER = 'nominatim';

    private const CACHE_DAYS = 7;

    private const MAX_RESULTS = 5;

    private const PAUSE = 'nominatim:pause';

    private const PAUSE_SECONDS = 30;

    /**
     * Con $settlements, solo ciudades, pueblos y aldeas (capturar, #130): «name» es
     * su nombre corto («Girona») y «label», el completo para elegir entre iguales.
     *
     * @return list<array{name: string, label: string, latitude: float, longitude: float}>|null null si hay que esperar (el límite o un fallo de Nominatim)
     */
    public function search(string $query, string $locale, bool $settlements = false): ?array
    {
        $query = Str::of($query)->squish()->lower()->limit(120, '')->toString();
        $key = 'nominatim:'.($settlements ? 'settlement:' : '').$locale.':'.hash('sha256', $query);

        /** @var list<array{name: string, label: string, latitude: float, longitude: float}>|null $cached */
        $cached = Cache::get($key);

        return $cached ?? $this->ask($key, $query, $locale, $settlements);
    }

    /**
     * Pregunta a Nominatim si se puede y guarda la respuesta.
     *
     * @return list<array{name: string, label: string, latitude: float, longitude: float}>|null
     */
    private function ask(string $key, string $query, string $locale, bool $settlements): ?array
    {
        // Why this way: hit() suma y comprueba en un solo paso; con tooManyAttempts() y después
        // hit(), dos búsquedas en el mismo segundo podían pasar las dos.
        if (Cache::has(self::PAUSE) || RateLimiter::hit(self::LIMITER, 1) > 1) {
            return null;
        }

        $results = $this->request($query, $locale, $settlements);

        // Why this way: un fallo no se guarda como «sin resultados» (lo diría a todo el mundo
        // durante una semana), y tras él se deja descansar a Nominatim: su política permite
        // bloquear a quien sigue insistiendo después de un error.
        $results === null
            ? Cache::put(self::PAUSE, true, now()->addSeconds(self::PAUSE_SECONDS))
            : Cache::put($key, $results, now()->addDays(self::CACHE_DAYS));

        return $results;
    }

    /**
     * @return list<array{name: string, label: string, latitude: float, longitude: float}>|null null si falla
     */
    private function request(string $query, string $locale, bool $settlements): ?array
    {
        try {
            $response = Http::withUserAgent((string) config('zbooks.nominatim.user_agent'))
                ->timeout(5)
                ->get((string) config('zbooks.nominatim.url'), self::params($query, $locale, $settlements));
        } catch (ConnectionException) {
            return null;
        }

        $places = $response->json();
        if (! $response->successful() || ! self::isPlaceList($places)) {
            return null;
        }

        return array_map(fn (array $place): array => self::result($place, $settlements), $places);
    }

    /**
     * @phpstan-assert-if-true list<array{display_name: string, name?: string, lat: string, lon: string}> $places
     */
    private static function isPlaceList(mixed $places): bool
    {
        return is_array($places) && array_is_list($places)
            && array_all($places, fn (mixed $place): bool => is_array($place)
                && isset($place['display_name'], $place['lat'], $place['lon']));
    }

    /**
     * @return array<string, string|int>
     */
    private static function params(string $query, string $locale, bool $settlements): array
    {
        return array_filter([
            'q' => $query,
            'format' => 'jsonv2',
            'limit' => self::MAX_RESULTS,
            'accept-language' => $locale,
            'featureType' => $settlements ? 'settlement' : null,
        ]);
    }

    /**
     * @param  array{display_name: string, name?: string, lat: string, lon: string}  $place
     * @return array{name: string, label: string, latitude: float, longitude: float}
     */
    private static function result(array $place, bool $settlements): array
    {
        $shortName = (string) ($place['name'] ?? '');

        return [
            'name' => $settlements && $shortName !== '' ? $shortName : $place['display_name'],
            'label' => $place['display_name'],
            'latitude' => (float) $place['lat'],
            'longitude' => (float) $place['lon'],
        ];
    }
}
