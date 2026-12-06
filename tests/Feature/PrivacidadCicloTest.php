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

const EXACT_TIME = '/\b([01]?\d|2[0-3]):[0-5]\d\b/';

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
    $this->book->forceFill(['status' => BookStatus::Released, 'current_holder_id' => null])->save();
    $this->travelBack();
    $this->zbid = $this->book->code()->formatted();
});

/** Texto visible de la página, sin etiquetas: lo que de verdad lee una persona */
function visibleText(TestResponse $response): string
{
    return html_entity_decode(strip_tags((string) preg_replace('~<(script|style)\b.*?</\1>~s', '', $response->getContent())));
}

function assertNoTimesOrAuthors(TestResponse $response, User ...$others): void
{
    $response->assertOk();
    $text = visibleText($response);

    expect($text)->not->toMatch(EXACT_TIME);
    foreach ($others as $otherBook) {
        $response->assertDontSee($otherBook->username)->assertDontSee($otherBook->email);
    }
}

it('la ficha, sin sesión, no dice quién ni a qué hora', function () {
    assertNoTimesOrAuthors($this->get('/b/'.$this->zbid), $this->ana);
    $this->get('/b/'.$this->zbid)->assertSeeText(['Un usuario', 'Liberado'])->assertSeeText(' · ');
})->group('critico');

it('la ficha, para otro usuario, tampoco', function () {
    assertNoTimesOrAuthors($this->actingAs($this->marcos)->get('/b/'.$this->zbid), $this->ana);
})->group('critico');

it('quien escribió una entrada se ve a sí mismo como «Tú», y a nadie más', function () {
    $this->book->forceFill(['status' => BookStatus::OnShelf, 'current_holder_id' => $this->marcos->id])->save();
    $this->book->journalEntries()->create(['user_id' => $this->marcos->id, 'type' => JournalEntryType::Registered]);

    $response = $this->actingAs($this->marcos)->get('/b/'.$this->zbid);

    assertNoTimesOrAuthors($response, $this->ana);
    $response->assertSeeText(['Tú', 'Un usuario']);
})->group('critico');

it('Mis libros, de quien lo liberó, no dice quién lo tiene ni a qué hora', function () {
    $this->book->forceFill(['status' => BookStatus::OnShelf, 'current_holder_id' => $this->marcos->id])->save();

    assertNoTimesOrAuthors($this->actingAs($this->ana)->get('/books'), $this->marcos);
})->group('critico');

it('las fechas públicas van con franja: «28 nov. 2026 · tarde»', function () {
    app()->setLocale('es');
    $this->travelTo(now()->setTimezone('Europe/Madrid')->setTime(18, 0)->utc());
    $entry = $this->book->journalEntries()->create(['user_id' => $this->ana->id, 'type' => JournalEntryType::Registered]);

    expect($entry->moment()->label())->toEndWith('· tarde');
});

it('solo el autor puede verse en una entrada: ni los demás ni quien no tiene sesión', function () {
    $entry = JournalEntry::where('user_id', $this->ana->id)->first();
    $withoutAuthor = new JournalEntry(['user_id' => null]);

    expect(Gate::forUser($this->ana)->allows('viewAuthor', $entry))->toBeTrue()
        ->and(Gate::forUser($this->marcos)->allows('viewAuthor', $entry))->toBeFalse()
        ->and(Gate::forUser(null)->allows('viewAuthor', $entry))->toBeFalse()
        ->and(Gate::forUser($this->marcos)->allows('viewAuthor', $withoutAuthor))->toBeFalse();
})->group('critico');
