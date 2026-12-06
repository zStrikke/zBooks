<?php

use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Models\User;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/*
| Las vistas solo pintan (#317): lo que necesitan llega de la Action o de un view composer,
| y lo que se repite en la página (el menú de escritorio y el panel de móvil) se calcula
| una sola vez.
*/

/** Las consultas que lanza un GET, con su SQL */
function queriesOf(string $url, User $user): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->actingAs($user)->get($url)->assertOk();
    DB::disableQueryLog();

    return array_column(DB::getQueryLog(), 'query');
}

it('la cabecera pregunta una sola vez por Mi zona y por las cifras del menú, también donde la página usa Mi zona', function (string $url) {
    $user = User::factory()->create();

    $queries = queriesOf($url, $user);

    expect(array_filter($queries, fn (string $sql) => str_contains($sql, 'from "user_zones"')))->toHaveCount(1)
        ->and(array_filter($queries, fn (string $sql) => str_contains($sql, 'from "books"') && str_contains($sql, '"registered_by" = ?') && str_contains($sql, 'count(*)')))->toHaveCount(1);
})->with(['Mis libros' => '/books', 'Libros cerca' => '/nearby', 'Mi cuenta' => '/account']);

it('tras cambiar Mi zona, la cabecera enseña la de ahora, aunque sea el mismo usuario', function () {
    $user = User::factory()->create();
    $user->homeZone()->create([
        'kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.40, 2.17), 'radius_m' => 2500, 'is_active' => true,
    ]);

    $this->actingAs($user)->get('/books')->assertSee('aria-checked="true"', false);
    $this->actingAs($user)->patch(route('account.zone.toggle'), ['active' => 0]);
    $this->actingAs($user)->get('/books')->assertSee('aria-checked="false"', false)->assertDontSee('aria-checked="true"', false);
});

it('el interruptor de Mi zona tiene un id fijo en cada sitio, no uno al azar', function () {
    $user = User::factory()->create();
    $user->homeZone()->create([
        'kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.40, 2.17), 'radius_m' => 2500, 'is_active' => true,
    ]);

    $html = (string) $this->actingAs($user)->get('/books')->getContent();

    expect($html)->toContain('id="zone-toggle-menu"')->toContain('id="zone-toggle-panel"');
});

// Lo que se puede ver en el código: consultas, relaciones con () y las llamadas que consultan.
// Una relación leída como propiedad no se ve aquí; la cuentan los tests de consultas de arriba
it('ninguna vista lanza consultas propias (salvo el panel de desarrollo)', function () {
    $offending = collect(File::allFiles(resource_path('views')))
        ->reject(fn ($file) => str_starts_with($file->getRelativePath(), 'dev'))
        ->filter(fn ($file) => preg_match('/::(query|where|find|first)\(|->\w+\(\)->(first|get|count|exists|pluck)\(|keysReportedBy|pendingBy|ProfileStats::/', $file->getContents()))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offending)->toBe([]);
});
