<?php

use App\Actions\Books\CaptureBook;
use App\Actions\Books\ReleaseBook;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Vite;

/*
| Mapas en el navegador (#167): Pest no ejecuta JavaScript, y un mapa vacío
| (#164) llegó al PO sin que fallara ningún test. Estos abren las páginas en
| Chromium y comprueban que Leaflet arranca y pinta su chincheta o su círculo.
|
| Nada sale a internet: las teselas son una imagen en línea y Nominatim se
| simula en el servidor.
*/

pest()->group('navegador');

/** Una tesela transparente de 1×1: el mapa se pinta sin pedir nada fuera */
const BLANK_TILE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

beforeEach(function () {
    // Siempre los assets compilados, como en la CI: con Vite en marcha (make front),
    // public/hot apunta a localhost:5173, que desde el Chromium del contenedor no existe.
    Vite::useHotFile(storage_path('framework/testing/sin-vite.hot'));
    config(['zbooks.map.tiles' => BLANK_TILE]);
    Http::preventStrayRequests();

    $this->lucia = User::factory()->create();
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'La sombra del viento']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => $this->lucia->id]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->zbid = $this->book->code()->formatted();
});

/**
 * Espera a que una expresión de JavaScript sea verdadera: Leaflet se carga
 * después de la página (import dinámico) y no hay nada que esperar en el DOM.
 */
function waitUntil(mixed $page, string $js, int $ms = 5000): void
{
    $until = microtime(true) + $ms / 1000;
    while (microtime(true) < $until) {
        if ($page->script("Boolean({$js})") === true) {
            return;
        }
        usleep(100_000);
    }

    test()->fail("Esperando a que se cumpla en el navegador: {$js}");
}

it('liberar: el mapa arranca y la chincheta va donde se toca', function () {
    $this->actingAs($this->lucia);
    $page = visit(route('books.release', $this->zbid));

    waitUntil($page, "document.querySelector('.leaflet-container .leaflet-tile-loaded')");
    expect($page->script("document.querySelectorAll('.leaflet-marker-icon').length"))->toBe(0);

    $page->click('.leaflet-container');
    waitUntil($page, "document.querySelector('.leaflet-marker-icon')");

    expect($page->script("document.querySelector('input[name=latitude]').value"))->not->toBe('')
        ->and($page->script("document.querySelector('input[name=longitude]').value"))->not->toBe('');
    $page->assertNoJavaScriptErrors();
});

it('capturar con «Ciudad o pueblo»: al elegir la ciudad, el mapa pequeño pinta su círculo', function () {
    Http::fake(['*' => Http::response([['display_name' => 'Girona, Gironès, Cataluña, España', 'name' => 'Girona', 'lat' => '41.98', 'lon' => '2.82']])]);
    $this->actingAs(User::factory()->create());
    $page = visit(route('books.catch', $this->zbid));

    $page->radio('found', 'city')->type('#found-city', 'Giro');
    waitUntil($page, "[...document.querySelectorAll('button')].some((b) => b.textContent.includes('Girona, Gironès'))");
    $page->click('button:has-text("Girona, Gironès")');

    // El fallo de #164: el mapa salía vacío porque no encontraba su elemento
    waitUntil($page, "document.querySelector('[x-ref=map] path.leaflet-interactive')");
    expect($page->script("document.querySelector('input[name=found_place]').value"))->toBe('Girona');
    $page->assertNoJavaScriptErrors();
});

it('la ficha enseña dónde está: chincheta si se liberó en un punto, círculo si solo se sabe la ciudad', function (string $how, string $selector) {
    // Solo la ciudad: lo captura un invitado y se lo queda (en la estantería de un miembro no se enseña dónde está)
    $how === 'point'
        ? app(ReleaseBook::class)->release($this->lucia, $this->book, ['latitude' => 41.387917, 'longitude' => 2.185167, 'place_name' => 'Banco junto a la Cascada'])
        : app(CaptureBook::class)->capture(null, $this->book, ['found' => 'city', 'found_place' => 'Girona', 'found_latitude' => 41.98, 'found_longitude' => 2.82, 'outcome' => 'keep']);

    $page = visit('/b/'.$this->zbid);

    waitUntil($page, "document.querySelector('{$selector}')");
    $page->assertNoJavaScriptErrors();
})->with([
    'liberado en un punto' => ['point', '.leaflet-marker-icon'],
    'capturado por un invitado, solo la ciudad' => ['city', 'path.leaflet-interactive'],
]);

it('el viaje dibuja sus paradas numeradas, la línea y la «?» de la parada sin sitio', function () {
    $stops = [
        [JournalEntryType::Released, 'Parc de la Ciutadella', [41.3881, 2.1873], LocationKind::Point],
        [JournalEntryType::Caught, 'Girona', [41.9794, 2.8214], LocationKind::City],
        [JournalEntryType::Caught, null, null, null],
        [JournalEntryType::Released, 'Gare de Perpignan', [42.6965, 2.8796], LocationKind::Point],
    ];
    foreach ($stops as [$type, $place, $at, $kind]) {
        $this->book->journalEntries()->create(['by_guest' => true, 'type' => $type, 'place_name' => $place, 'location_kind' => $kind,
            'location' => $at === null ? null : Point::makeGeodetic(...$at)]);
    }

    $page = visit(route('books.journey', $this->zbid));

    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 4");
    expect($page->script("[...document.querySelectorAll('.journey-stop')].map((s) => s.textContent).sort().join(',')"))->toBe('1,2,4,?')
        ->and($page->script("document.querySelectorAll('path.leaflet-interactive').length"))->toBeGreaterThanOrEqual(3);
    $page->assertNoJavaScriptErrors();
});

it('libros cerca: el mapa pinta el radio de la zona y un marcador numerado por libro', function () {
    $ana = User::factory()->create();
    $ana->homeZone()->create(['kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.4036, 2.1744), 'radius_m' => 2500, 'is_active' => true]);
    app(ReleaseBook::class)->release($this->lucia, $this->book, ['latitude' => 41.4117, 'longitude' => 2.1744, 'place_name' => 'Jardinets de Gràcia']);

    $this->actingAs($ana);
    $page = visit(route('books.nearby'));

    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 1");
    expect($page->script("document.querySelector('.journey-stop').textContent"))->toBe('1')
        ->and($page->script("document.querySelectorAll('path.leaflet-interactive').length"))->toBe(1);
    $page->assertNoJavaScriptErrors();
});
