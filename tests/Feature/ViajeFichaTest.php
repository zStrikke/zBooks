<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;

/*
| Pestaña «Viaje» de la ficha (#171): pública, como el diario (CU-04). Paradas
| en orden, línea, km y número de paradas; nunca quién ni la hora (ADR-0010).
| El mapa se dibuja en el navegador: lo prueba tests/Browser/MapasTest.php.
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lucia_libera']);
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'La sombra del viento']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => $this->lucia->id]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->zbid = $this->book->code()->formatted();
});

/** El viaje del caso real: Ciutadella → Girona (ciudad) → ? → Perpiñán */
function realJourney(Book $book, User $releaser): void
{
    $entries = [
        [JournalEntryType::Released, 'Parc de la Ciutadella', [41.3881, 2.1873], LocationKind::Point],
        [JournalEntryType::Caught, 'Girona', [41.9794, 2.8214], LocationKind::City],
        [JournalEntryType::Caught, null, null, null],
        [JournalEntryType::Released, 'Gare de Perpignan', [42.6965, 2.8796], LocationKind::Point],
    ];
    foreach ($entries as [$type, $place, $at, $kind]) {
        $book->journalEntries()->create([
            'user_id' => $releaser->id, 'type' => $type, 'place_name' => $place, 'location_kind' => $kind,
            'location' => $at === null ? null : Point::makeGeodetic(...$at),
        ]);
    }
    $book->forceFill(['status' => BookStatus::Released, 'current_holder_id' => null])->save();
}

it('es pública: cualquiera ve el viaje, con sus paradas en orden, los km y el número de paradas', function () {
    realJourney($this->book, $this->lucia);

    $this->get(route('books.journey', $this->zbid))
        ->assertOk()
        ->assertSeeText(['Su viaje*', 'Recorrido', '≈ 164 km', 'Paradas', 'Paradas, en orden'])
        ->assertSeeTextInOrder(['Parc de la Ciutadella', 'Salida', 'Girona', '(solo la ciudad)', '≈ 84 km', 'Sin decir dónde', 'No suma', 'Gare de Perpignan', '≈ 80 km'])
        ->assertSee('x-data="journeyMap(', false);
})->group('critico');

it('la ficha y el viaje son dos pestañas, y la del viaje dice los km', function () {
    realJourney($this->book, $this->lucia);

    $this->get('/b/'.$this->zbid)
        ->assertSee(route('books.journey', $this->zbid), false)
        ->assertSeeText(['Ficha', 'Viaje · ≈ 164 km'])
        ->assertDontSee('x-data="journeyMap(', false);

    $this->get(route('books.journey', $this->zbid))
        ->assertSee(route('books.show', $this->zbid), false)
        ->assertSee('aria-current="page"', false);
});

it('«Dónde está» enlaza al viaje con su resumen', function () {
    realJourney($this->book, $this->lucia);

    $this->get('/b/'.$this->zbid)->assertSeeText('Ver su viaje: ≈ 164 km, 4 paradas');
});

it('sin liberar, el viaje aún no ha salido de casa', function () {
    $this->get(route('books.journey', $this->zbid))
        ->assertOk()
        ->assertSeeText('Todavía no ha salido de casa')
        ->assertDontSee('x-data="journeyMap(', false);
});

it('con una sola parada no hay km: su viaje acaba de empezar', function () {
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Released,
        'place_name' => 'Parc de la Ciutadella', 'location' => Point::makeGeodetic(41.3881, 2.1873), 'location_kind' => LocationKind::Point]);

    $this->get(route('books.journey', $this->zbid))
        ->assertSeeText(['Su viaje acaba de empezar', '—'])
        ->assertSee('x-data="journeyMap(', false);
});

it('si lo tiene un lector, el viaje acaba en la última parada conocida y lo dice', function () {
    realJourney($this->book, $this->lucia);
    $marcos = User::factory()->create(['username' => 'marcos_lee']);
    $this->book->journalEntries()->create(['user_id' => $marcos->id, 'type' => JournalEntryType::Caught]);
    $this->book->forceFill(['status' => BookStatus::OnShelf, 'current_holder_id' => $marcos->id])->save();

    $this->get(route('books.journey', $this->zbid))
        ->assertSeeText(['Ahora está en manos de un lector', 'no enseñamos dónde está ahora ni quién lo tiene'])
        ->assertDontSee('marcos_lee');
})->group('critico');

it('nunca dice quién ni la hora exacta', function () {
    realJourney($this->book, $this->lucia);

    $html = $this->get(route('books.journey', $this->zbid))->getContent();
    $text = preg_replace('/\s+/', ' ', strip_tags((string) preg_replace('#<script.*?</script>#s', '', (string) $html)));

    expect($html)->not->toContain('lucia_libera')
        ->and($text)->not->toMatch('/\b([01]?\d|2[0-3]):[0-5]\d\b/')
        ->and($text)->toContain('Un usuario');
})->group('critico');

it('acepta el ZBID escrito como sea y lleva a su forma con guion; si no existe, 404', function () {
    $this->get(route('books.journey', strtolower(str_replace('-', '', $this->zbid))))
        ->assertRedirect(route('books.journey', $this->zbid));
    $this->get(route('books.journey', '0000-0000'))->assertNotFound();
});
