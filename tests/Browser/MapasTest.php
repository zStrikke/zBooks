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
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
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

/** Ana, con la zona en la plaça del Sol, y tres libros liberados cerca, del más cerca al más lejos */
function nearbyWithThreeBooks(User $lucia, Book $first): User
{
    $ana = User::factory()->create();
    $ana->homeZone()->create(['kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.4036, 2.1744), 'radius_m' => 2500, 'is_active' => true]);

    $books = [[$first, 41.4060], [null, 41.4100], [null, 41.4180]];
    foreach ($books as $i => [$book, $lat]) {
        $book ??= Book::factory()->for(Work::factory()->state(['title' => 'Libro '.($i + 1)]))
            ->create(['registered_by' => $lucia->id, 'current_holder_id' => $lucia->id]);
        app(ReleaseBook::class)->release($lucia, $book, ['latitude' => $lat, 'longitude' => 2.1744, 'place_name' => 'Sitio '.($i + 1)]);
    }

    return $ana;
}

it('libros cerca: pulsar el punto 3 marca su fila y la trae a la vista (#295)', function () {
    $this->actingAs(nearbyWithThreeBooks($this->lucia, $this->book));
    $page = visit(route('books.nearby'))->resize(1280, 800);

    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 3");
    // Los puntos son botones, en el orden de la lista, con su nombre
    expect($page->script("[...document.querySelectorAll('.leaflet-marker-icon[role=button]')].map(m => m.getAttribute('aria-label').split('.')[0]).join()"))->toBe('1,2,3');

    $page->click('.leaflet-marker-icon[aria-label^="3."]');
    waitUntil($page, "document.querySelector('[data-nearby-row=\"3\"]').hasAttribute('data-selected')");
    expect($page->script("document.querySelector('.leaflet-marker-icon[aria-label^=\"3.\"]').classList.contains('nearby-marker--selected')"))->toBeTrue()
        ->and($page->script("document.querySelectorAll('[data-selected]').length"))->toBe(1);
    // «Marcado en el mapa» se ve solo en la fila 3
    waitUntil($page, "[...document.querySelectorAll('[data-nearby-row] [x-show]')].filter(p => getComputedStyle(p).display !== 'none').map(p => p.closest('[data-nearby-row]').dataset.nearbyRow).join() === '3'");

    // Pasar por la fila 3 y salir no la hunde: sigue encima de las demás
    $page->hover('[data-nearby-row="3"]')->hover('[data-nearby-row="1"]')->hover('#nearby-list');
    expect($page->script("Number(document.querySelector('.leaflet-marker-icon[aria-label^=\"3.\"]').style.zIndex) > Number(document.querySelector('.leaflet-marker-icon[aria-label^=\"1.\"]').style.zIndex)"))->toBeTrue();

    // La fila queda dentro de su lista (que en escritorio se desplaza por dentro) y de la pantalla
    waitUntil($page, "(() => { const r = document.querySelector('[data-nearby-row=\"3\"]').getBoundingClientRect(); const l = document.querySelector('[data-nearby-list]').getBoundingClientRect(); return r.top >= l.top - 1 && r.bottom <= l.bottom + 1 && r.bottom <= innerHeight; })()");
    $page->assertNoJavaScriptErrors();
});

it('libros cerca: el ratón o el foco sobre una fila resaltan su punto (#295)', function () {
    $this->actingAs(nearbyWithThreeBooks($this->lucia, $this->book));
    $page = visit(route('books.nearby'))->resize(1280, 800);
    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 3");

    $page->hover('[data-nearby-row="2"]');
    waitUntil($page, "document.querySelector('.leaflet-marker-icon[aria-label^=\"2.\"]').classList.contains('nearby-marker--lit')");

    $page->hover('#nearby-list');
    $page->script("document.querySelector('[data-nearby-row=\"1\"] a').focus()");
    waitUntil($page, "document.querySelector('.leaflet-marker-icon[aria-label^=\"1.\"]').classList.contains('nearby-marker--lit')");
    expect($page->script("document.querySelector('.leaflet-marker-icon[aria-label^=\"2.\"]').classList.contains('nearby-marker--lit')"))->toBeFalse();

    // Con el foco en la fila 1, pasar el ratón por la 2 y salir deja resaltado el 1
    $page->hover('[data-nearby-row="2"]')->hover('#nearby-list');
    waitUntil($page, "document.querySelector('.leaflet-marker-icon[aria-label^=\"1.\"]').classList.contains('nearby-marker--lit')");
    $page->assertNoJavaScriptErrors();
});

it('libros cerca: con el teclado, Intro sobre un punto marca su fila (#295)', function () {
    $this->actingAs(nearbyWithThreeBooks($this->lucia, $this->book));
    $page = visit(route('books.nearby'))->resize(1280, 800);
    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 3");

    $page->keys('.leaflet-marker-icon[aria-label^="2."]', 'Enter');
    waitUntil($page, "document.querySelector('[data-nearby-row=\"2\"]').hasAttribute('data-selected')");
    $page->assertNoJavaScriptErrors();
});

it('libros cerca en móvil: el punto abre un globo y «Ver en la lista» baja hasta su fila (#295)', function () {
    $this->actingAs(nearbyWithThreeBooks($this->lucia, $this->book));
    $page = visit(route('books.nearby'))->resize(390, 844);
    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 3");

    $page->click('.leaflet-marker-icon[aria-label^="3."]');
    waitUntil($page, "document.querySelector('.leaflet-popup')");
    expect($page->script("document.querySelector('.leaflet-popup').textContent"))->toContain('3. Libro 3')->toContain('Ver en la lista');

    $page->click('.leaflet-popup button[data-see-in-list]');
    waitUntil($page, "(() => { const r = document.querySelector('[data-nearby-row=\"3\"]').getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight; })()");
    expect($page->script("document.activeElement.closest('[data-nearby-row]')?.dataset.nearbyRow"))->toBe('3')
        ->and($page->script("!!document.querySelector('.leaflet-popup')"))->toBeFalse();
    $page->assertNoJavaScriptErrors();
});

it('libros cerca: un toque en una fila no deja su punto resaltado (#295)', function () {
    $this->actingAs(nearbyWithThreeBooks($this->lucia, $this->book));
    $page = visit(route('books.nearby'))->resize(1280, 800);
    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 3");

    // Lo que manda el navegador al tocar: pointerenter táctil y un mouseenter emulado, sin mouseleave
    $page->script("(() => { const row = document.querySelector('[data-nearby-row=\"2\"]'); row.dispatchEvent(new PointerEvent('pointerenter', { pointerType: 'touch' })); row.dispatchEvent(new MouseEvent('mouseenter')); })()");
    $page->wait(0.2);
    expect($page->script("document.querySelector('.leaflet-marker-icon[aria-label^=\"2.\"]').classList.contains('nearby-marker--lit')"))->toBeFalse();
    $page->assertNoJavaScriptErrors();
});

it('libros cerca: el globo de móvil se cierra al marcar otro punto con el teclado en escritorio (#295)', function () {
    $this->actingAs(nearbyWithThreeBooks($this->lucia, $this->book));
    $page = visit(route('books.nearby'))->resize(390, 844);
    waitUntil($page, "document.querySelectorAll('.journey-stop').length === 3");

    $page->click('.leaflet-marker-icon[aria-label^="3."]');
    waitUntil($page, "document.querySelector('.leaflet-popup')");

    $page->resize(1280, 800);
    // Con el ratón, Leaflet ya cierra el globo al pulsar otro punto; con el teclado, no
    $page->keys('.leaflet-marker-icon[aria-label^="1."]', 'Enter');
    waitUntil($page, "document.querySelector('[data-nearby-row=\"1\"]').hasAttribute('data-selected')");
    // Leaflet lo quita del DOM tras la animación de salida
    waitUntil($page, "!document.querySelector('.leaflet-popup')");
    $page->assertNoJavaScriptErrors();
});
