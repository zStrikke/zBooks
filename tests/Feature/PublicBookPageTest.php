<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/*
| Ficha pública sin ZBID (#230, ADR-0022): el ZBID es la prueba de tener el libro en la
| mano (ADR-0015), así que la ficha que se ve desde «Libros cerca» va por un
| identificador público, sin el código y sin acciones. La del QR (/b/{zbid}) sigue igual.
*/

const STATION = [42.6966, 2.8794];

beforeEach(function () {
    $this->lucia = User::factory()->create();
    $this->book = Book::factory()
        ->for(Work::factory()->state(['title' => 'La sombra del viento']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => null, 'status' => BookStatus::Released, 'note' => 'Para quien necesite perderse un rato.']);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->book->journalEntries()->create([
        'user_id' => $this->lucia->id, 'type' => JournalEntryType::Released, 'place_name' => 'Sala de espera de la estación',
        'location' => Point::makeGeodetic(...STATION), 'location_kind' => LocationKind::Point,
    ]);
    Review::factory()->for($this->book)->create(['user_id' => $this->lucia->id, 'rating' => 5]);
    $this->zbid = $this->book->code()->formatted();
    $this->public = route('books.public.show', $this->book->public_id);
});

/** Ni el ZBID tal cual ni con guion, en ninguna parte de la respuesta */
function assertNoZbid(TestResponse $response, Book $book): void
{
    $html = strtolower((string) $response->getContent());

    expect($html)->not->toContain(strtolower($book->zbid))
        ->not->toContain(strtolower($book->code()->formatted()));
}

it('cada ejemplar tiene un identificador público (ULID) que no tiene que ver con su ZBID', function () {
    expect($this->book->public_id)->toMatch('/^[0-9a-hjkmnp-tv-z]{26}$/')
        ->and($this->book->public_id)->not->toContain(strtolower($this->book->zbid));
});

it('la ficha pública y su viaje no enseñan el ZBID, tampoco a quien lo tiene', function () {
    assertNoZbid($this->get($this->public)->assertOk()->assertSee('La sombra del viento'), $this->book);
    assertNoZbid($this->get(route('books.public.journey', $this->book->public_id))->assertOk(), $this->book);

    // Ni a quien lo registró ni a quien lo tiene en su estantería: la pública es la pública
    $this->book->forceFill(['current_holder_id' => $this->lucia->id, 'status' => BookStatus::OnShelf])->save();
    assertNoZbid($this->actingAs($this->lucia)->get($this->public)->assertOk(), $this->book);
})->group('critico');

it('la ficha pública no ofrece acciones: explica que hace falta el libro en la mano y lleva al buscador', function () {
    $this->get($this->public)
        ->assertDontSee('Lo he encontrado')
        ->assertSee('¿Lo tienes en la mano?')
        ->assertSee('Esta ficha es pública y no enseña el código del libro.')
        ->assertSee(route('zbid.search'), false);
});

it('sus pestañas y el enlace al viaje se quedan en la ficha pública', function () {
    $this->get($this->public)
        ->assertSee(route('books.public.journey', $this->book->public_id), false)
        ->assertDontSee('/b/', false);
});

it('la ficha por ZBID, la del QR, sigue enseñando el código y la captura', function () {
    $this->get("/b/{$this->zbid}")
        ->assertOk()
        ->assertSee($this->zbid)
        ->assertSee('Lo he encontrado');
});

it('un ZBID no abre la ficha pública ni un identificador público la del ZBID', function () {
    $this->get("/books/{$this->book->zbid}")->assertNotFound();
    $this->get("/b/{$this->book->public_id}")->assertNotFound();
    $this->get('/books/'.strtolower((string) Str::ulid()))->assertNotFound();
});

it('la ficha pública tiene el mismo límite de intentos que el buscador de ZBID', function () {
    for ($i = 0; $i < Book::SEARCH_ATTEMPTS_PER_MINUTE; $i++) {
        $this->get($this->public)->assertOk();
    }

    $this->get($this->public)->assertTooManyRequests();

    // Con su propio contador: curiosear fichas no gasta los intentos del buscador de ZBID
    $this->get(route('zbid.search', ['code' => $this->zbid]))->assertRedirect();
});

it('«Libros cerca» enlaza a la ficha pública, nunca por ZBID', function () {
    $ana = User::factory()->create();
    $ana->homeZone()->create([
        'kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(...STATION), 'radius_m' => 2500, 'is_active' => true,
    ]);

    $response = $this->actingAs($ana)->get(route('books.nearby'))
        ->assertOk()
        ->assertSee($this->public, false);
    assertNoZbid($response, $this->book);
})->group('critico');
