<?php

namespace App\Providers;

use App\Books\BookLookup;
use App\Books\FallbackBookLookup;
use App\Books\GoogleBooks;
use App\Books\OpenLibrary;
use App\Geo\Geocoder;
use App\Geo\Nominatim;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Enlaza los contratos de los adaptadores externos (#328, ADR-0025) con el proveedor
 * que dice la configuración. Quien los usa pide el contrato y no sabe cuál responde.
 *
 * Good for learning: register() solo enlaza (aún no hay que construir nada), y bind()
 * guarda una función que se ejecuta cada vez que alguien pide el contrato. Así la
 * configuración se lee en ese momento, y un test puede cambiarla antes de pedirlo.
 */
class AdapterServiceProvider extends ServiceProvider
{
    /** Proveedores de geocodificación: el nombre de `zbooks.geocoder` → su clase */
    public const GEOCODERS = [
        'nominatim' => Nominatim::class,
    ];

    /** Proveedores de datos por ISBN: los nombres de `zbooks.book_lookup` → su clase */
    public const BOOK_LOOKUPS = [
        'open_library' => OpenLibrary::class,
        'google_books' => GoogleBooks::class,
    ];

    public function register(): void
    {
        $this->app->bind(Geocoder::class, fn (): Geocoder => $this->app->make(self::geocoderClass()));
        $this->app->bind(BookLookup::class, fn (): BookLookup => $this->bookLookupChain());
    }

    /**
     * Why this way: un proveedor mal escrito en el .env falla al arrancar (también
     * `php artisan migrate` en el despliegue), no en la primera búsqueda de un usuario.
     */
    public function boot(): void
    {
        self::geocoderClass();
        self::bookLookupClasses();
    }

    /** @return class-string<Geocoder> */
    private static function geocoderClass(): string
    {
        // `GEOCODER=` vacío en el .env es «el de siempre», no un proveedor llamado ''
        $name = (string) config('zbooks.geocoder') ?: 'nominatim';

        return self::GEOCODERS[$name] ?? throw self::unknown('Geocoder', $name, 'zbooks.geocoder', self::GEOCODERS);
    }

    /** Los de la configuración, en orden: cada uno, el respaldo del anterior */
    private function bookLookupChain(): BookLookup
    {
        $lookups = array_map(fn (string $class): BookLookup => $this->app->make($class), self::bookLookupClasses());
        $chain = array_pop($lookups);

        foreach (array_reverse($lookups) as $lookup) {
            $chain = new FallbackBookLookup($lookup, $chain);
        }

        return $chain;
    }

    /** @return non-empty-list<class-string<BookLookup>> */
    private static function bookLookupClasses(): array
    {
        $names = array_filter(array_map(trim(...), explode(',', (string) config('zbooks.book_lookup')))) ?: ['open_library', 'google_books'];

        return array_values(array_map(
            fn (string $name): string => self::BOOK_LOOKUPS[$name] ?? throw self::unknown('BookLookup', $name, 'zbooks.book_lookup', self::BOOK_LOOKUPS),
            $names,
        ));
    }

    /** @param  array<string, class-string>  $known */
    private static function unknown(string $contract, string $name, string $key, array $known): InvalidArgumentException
    {
        return new InvalidArgumentException("{$contract} «{$name}» desconocido en {$key}. Los que hay: ".implode(', ', array_keys($known)).'.');
    }
}
