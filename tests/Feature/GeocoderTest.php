<?php

use App\Geo\Geocoder;
use App\Geo\Nominatim;
use App\Models\User;
use App\Providers\AdapterServiceProvider;

/*
| El buscador de direcciones es un contrato (#328, ADR-0025): los controladores piden un
| Geocoder y el service provider les da el de la configuración. Cambiar de proveedor es
| cambiar `zbooks.geocoder`.
*/

/** Un Geocoder falso: responde siempre lo mismo y apunta qué le han preguntado */
function fakeGeocoder(?array $results): Geocoder
{
    return new class($results) implements Geocoder
    {
        /** @var list<array{query: string, locale: string, settlements: bool}> */
        public array $calls = [];

        public function __construct(private ?array $results) {}

        public function search(string $query, string $locale, bool $settlements = false): ?array
        {
            $this->calls[] = compact('query', 'locale', 'settlements');

            return $this->results;
        }
    };
}

it('por defecto, el Geocoder es Nominatim', function () {
    expect(app(Geocoder::class))->toBeInstanceOf(Nominatim::class);
});

it('un proveedor que no existe en la configuración falla al arrancar, con su nombre', function () {
    config(['zbooks.geocoder' => 'inventado']);

    (new AdapterServiceProvider(app()))->boot();
})->throws(InvalidArgumentException::class, 'inventado');

it('GEOCODER vacío en el .env es el de siempre', function () {
    config(['zbooks.geocoder' => '']);

    expect(app(Geocoder::class))->toBeInstanceOf(Nominatim::class);
});

it('los buscadores usan el Geocoder del contenedor, sea cual sea', function () {
    $fake = fakeGeocoder([['name' => 'Girona', 'label' => 'Girona, Catalunya', 'latitude' => 41.98, 'longitude' => 2.82]]);
    app()->instance(Geocoder::class, $fake);

    $this->getJson('/places/cities?q=giro')->assertOk()->assertJsonPath('results.0.name', 'Girona');
    $this->getJson('/places/search?q=plaza')->assertOk();
    $this->actingAs(User::factory()->create())->getJson('/account/zone/search?q=calle')->assertOk();

    expect($fake->calls)->toBe([
        ['query' => 'giro', 'locale' => 'es', 'settlements' => true],
        ['query' => 'plaza', 'locale' => 'es', 'settlements' => false],
        ['query' => 'calle', 'locale' => 'es', 'settlements' => false],
    ]);
});

it('si el Geocoder pide esperar (null), los buscadores responden 429', function () {
    app()->instance(Geocoder::class, fakeGeocoder(null));

    $this->getJson('/places/search?q=plaza')->assertStatus(429);
});
