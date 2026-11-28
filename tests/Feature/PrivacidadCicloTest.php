<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;

/*
| Privacidad del ciclo (#33, ADR-0010): nadie ve quién liberó o tiene un libro,
| ni a qué hora exacta. Recorre las páginas que enseñan el diario.
*/

const HORA_EXACTA = '/\b([01]?\d|2[0-3]):[0-5]\d\b/';

beforeEach(function () {
    $this->ana = User::factory()->create(['username' => 'ana_libera', 'email' => 'ana@ejemplo.test']);
    $this->marcos = User::factory()->create(['username' => 'marcos_lee', 'email' => 'marcos@ejemplo.test']);

    // Ana lo registra y lo libera a las 18:47 de Madrid; ahora lo tiene Marcos
    $this->travel(-2)->hours();
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'Rayuela']))
        ->create(['registered_by' => $this->ana->id, 'current_holder_id' => $this->ana->id]);
    $this->book->journalEntries()->create(['user_id' => $this->ana->id, 'type' => JournalEntryType::Registered]);
    $this->book->journalEntries()->create([
        'user_id' => $this->ana->id, 'type' => JournalEntryType::Released,
        'place_name' => 'Estación de Sants', 'location' => Point::makeGeodetic(41.379, 2.140), 'location_kind' => LocationKind::Point,
    ]);
    $this->book->update(['status' => BookStatus::Released, 'current_holder_id' => null]);
    $this->travelBack();
    $this->zbid = $this->book->code()->formatted();
});

/** Texto visible de la página, sin etiquetas: lo que de verdad lee una persona */
function textoDe(TestResponse $respuesta): string
{
    return html_entity_decode(strip_tags((string) preg_replace('~<(script|style)\b.*?</\1>~s', '', $respuesta->getContent())));
}

function sinHorasNiAutores(TestResponse $respuesta, User ...$ajenos): void
{
    $respuesta->assertOk();
    $texto = textoDe($respuesta);

    expect($texto)->not->toMatch(HORA_EXACTA);
    foreach ($ajenos as $ajeno) {
        $respuesta->assertDontSee($ajeno->username)->assertDontSee($ajeno->email);
    }
}

it('la ficha, sin sesión, no dice quién ni a qué hora', function () {
    sinHorasNiAutores($this->get('/b/'.$this->zbid), $this->ana);
    $this->get('/b/'.$this->zbid)->assertSeeText(['Un usuario', 'Liberado'])->assertSeeText(' · ');
})->group('critico');

it('la ficha, para otro usuario, tampoco', function () {
    sinHorasNiAutores($this->actingAs($this->marcos)->get('/b/'.$this->zbid), $this->ana);
})->group('critico');

it('quien escribió una entrada se ve a sí mismo como «Tú», y a nadie más', function () {
    $this->book->update(['status' => BookStatus::OnShelf, 'current_holder_id' => $this->marcos->id]);
    $this->book->journalEntries()->create(['user_id' => $this->marcos->id, 'type' => JournalEntryType::Registered]);

    $respuesta = $this->actingAs($this->marcos)->get('/b/'.$this->zbid);

    sinHorasNiAutores($respuesta, $this->ana);
    $respuesta->assertSeeText(['Tú', 'Un usuario']);
})->group('critico');

it('Mis libros, de quien lo liberó, no dice quién lo tiene ni a qué hora', function () {
    $this->book->update(['status' => BookStatus::OnShelf, 'current_holder_id' => $this->marcos->id]);

    sinHorasNiAutores($this->actingAs($this->ana)->get('/books'), $this->marcos);
})->group('critico');

it('las fechas públicas van con franja: «28 nov. 2026 · tarde»', function () {
    app()->setLocale('es');
    $this->travelTo(now()->setTimezone('Europe/Madrid')->setTime(18, 0)->utc());
    $entrada = $this->book->journalEntries()->create(['user_id' => $this->ana->id, 'type' => JournalEntryType::Registered]);

    expect($entrada->moment()->label())->toEndWith('· tarde');
});

it('solo el autor puede verse en una entrada: ni los demás ni quien no tiene sesión', function () {
    $entrada = JournalEntry::where('user_id', $this->ana->id)->first();
    $sinAutor = new JournalEntry(['user_id' => null]);

    expect(Gate::forUser($this->ana)->allows('viewAuthor', $entrada))->toBeTrue()
        ->and(Gate::forUser($this->marcos)->allows('viewAuthor', $entrada))->toBeFalse()
        ->and(Gate::forUser(null)->allows('viewAuthor', $entrada))->toBeFalse()
        ->and(Gate::forUser($this->marcos)->allows('viewAuthor', $sinAutor))->toBeFalse();
})->group('critico');
