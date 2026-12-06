<?php

namespace App\Providers;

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

    public function register(): void
    {
        $this->app->bind(Geocoder::class, fn (): Geocoder => $this->app->make(self::geocoderClass()));
    }

    /**
     * Why this way: un proveedor mal escrito en el .env falla al arrancar (también
     * `php artisan migrate` en el despliegue), no en la primera búsqueda de un usuario.
     */
    public function boot(): void
    {
        self::geocoderClass();
    }

    /** @return class-string<Geocoder> */
    private static function geocoderClass(): string
    {
        // `GEOCODER=` vacío en el .env es «el de siempre», no un proveedor llamado ''
        $name = (string) config('zbooks.geocoder') ?: 'nominatim';

        return self::GEOCODERS[$name] ?? throw new InvalidArgumentException(
            "Geocoder «{$name}» desconocido en zbooks.geocoder. Los que hay: ".implode(', ', array_keys(self::GEOCODERS)).'.'
        );
    }
}
