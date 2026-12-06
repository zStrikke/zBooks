<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Console\Scheduling\Schedule;

/*
| Perdido a los 12 meses (#225): un libro liberado o en manos de un invitado sin
| entradas nuevas en el diario en 12 meses se da por perdido. En una estantería
| nunca. Si alguien lo encuentra, lo captura y el viaje sigue.
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lucia_libera']);
    $this->marcos = User::factory()->create(['username' => 'marcos_lee']);
});

/** Un libro de Lucía cuya última entrada del diario es de hace $months meses (y un día) */
function quietBook(BookStatus $status, int $months = 12): Book
{
    $lucia = test()->lucia;
    $book = Book::factory()->for(Work::factory()->state(['title' => 'La sombra del viento']))->create([
        'registered_by' => $lucia->id, 'status' => $status,
        'current_holder_id' => in_array($status, [BookStatus::OnShelf, BookStatus::Archived], true) ? $lucia->id : null,
    ]);
    $at = now()->subMonths($months)->subDay();
    $book->journalEntries()->forceCreate(['user_id' => $lucia->id, 'type' => JournalEntryType::Registered, 'created_at' => $at->copy()->subWeek()]);
    $book->journalEntries()->forceCreate([
        'user_id' => $lucia->id, 'type' => JournalEntryType::Released, 'place_name' => 'Gare de Perpignan',
        'location' => Point::makeGeodetic(42.6966, 2.8794), 'location_kind' => LocationKind::Point, 'created_at' => $at,
    ]);

    return $book;
}

function markLost(): void
{
    test()->artisan('zbooks:mark-lost')->assertSuccessful();
}

describe('la tarea', function () {
    it('da por perdido un libro liberado o en manos de un invitado tras 12 meses sin noticias', function (BookStatus $status) {
        $book = quietBook($status);

        markLost();

        $entry = $book->journalEntries()->latest('id')->first();
        expect($book->fresh()->status)->toBe(BookStatus::Lost)
            ->and($entry->type)->toBe(JournalEntryType::Lost)
            ->and($entry->user_id)->toBeNull()
            ->and($entry->by_guest)->toBeFalse()
            // La deja la tarea de cada noche: solo la fecha, sin franja
            ->and($entry->moment()->period())->toBeNull();
    })->with([
        'liberado' => BookStatus::Released,
        'en manos de un invitado' => BookStatus::Caught,
    ])->group('critico');

    it('no lo da por perdido si ha habido noticias en los últimos 12 meses', function () {
        $book = quietBook(BookStatus::Released, months: 11);

        markLost();

        expect($book->fresh()->status)->toBe(BookStatus::Released)
            ->and($book->journalEntries()->where('type', JournalEntryType::Lost)->exists())->toBeFalse();
    });

    it('en la estantería de un usuario, o retirado, nunca se pierde', function (BookStatus $status) {
        $book = quietBook($status, months: 30);

        markLost();

        expect($book->fresh()->status)->toBe($status)
            ->and($book->journalEntries()->where('type', JournalEntryType::Lost)->exists())->toBeFalse();
    })->with([
        'en una estantería' => BookStatus::OnShelf,
        'retirado' => BookStatus::Archived,
    ]);

    it('repetirla no hace nada nuevo', function () {
        $book = quietBook(BookStatus::Released);

        markLost();
        $this->travel(13)->months();
        markLost();

        expect($book->journalEntries()->where('type', JournalEntryType::Lost)->count())->toBe(1);
    });

    it('se ejecuta cada día', function () {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'zbooks:mark-lost'));

        expect($event)->not->toBeNull()
            ->and($event->expression)->toBe('0 0 * * *')
            ->and($event->withoutOverlapping)->toBeTrue()
            ->and($event->onOneServer)->toBeTrue();
    });
});

describe('la ficha', function () {
    it('el diario termina con la marca «Perdido», sin autor, y no dice dónde está', function () {
        $book = quietBook(BookStatus::Released);
        markLost();

        $this->get('/b/'.$book->code()->formatted())
            ->assertSeeTextInOrder(['Perdido', 'Liberado', 'Gare de Perpignan', 'Perdido', 'Un año sin noticias.'])
            ->assertDontSeeText('Dónde está');
    });

    it('el formulario de captura también lo enseña como marca final', function () {
        $book = quietBook(BookStatus::Released);
        markLost();

        $this->get(route('books.catch', $book->code()->formatted()))
            ->assertOk()
            ->assertSeeTextInOrder(['Liberado', 'Perdido', 'Un año sin noticias.']);
    });

    it('si alguien lo captura, vuelve a circulación y el viaje sigue', function () {
        $book = quietBook(BookStatus::Released);
        markLost();
        $zbid = $book->code()->formatted();

        $this->actingAs($this->marcos)->post(route('books.catch.store', $zbid), ['found' => 'none', 'outcome' => 'keep'])
            ->assertRedirect(route('books.caught', $zbid));

        expect($book->fresh()->status)->toBe(BookStatus::OnShelf);
        $this->actingAs($this->marcos)->get('/b/'.$zbid)
            ->assertSeeTextInOrder(['Perdido', 'Un año sin noticias.', 'Capturado', 'Ha vuelto a aparecer: el viaje sigue.']);
    })->group('critico');
});
