<?php

use App\Actions\Books\TraceJourney;
use App\Books\Journey;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;

/*
| Recorrido y kilómetros de un libro (#170, ADR-0018): las paradas salen del
| diario, en orden; los km, en línea recta entre las paradas con sitio
| (ST_MakeLine y ST_Length sobre geography). Nunca quién ni la hora (ADR-0010).
*/

const CIUTADELLA = [41.3881, 2.1873];
const GIRONA = [41.9794, 2.8214];
const PERPIGNAN = [42.6965, 2.8796];

beforeEach(function () {
    $this->lucia = User::factory()->create();
    $this->book = Book::factory()->for(Work::factory())
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => $this->lucia->id]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
});

/**
 * Una entrada del diario con o sin sitio.
 *
 * @param  array{0: float, 1: float}|null  $at
 */
function stopAt(Book $book, JournalEntryType $type, ?array $at = null, ?string $place = null, LocationKind $kind = LocationKind::Point): void
{
    $book->journalEntries()->create([
        'by_guest' => true,
        'type' => $type,
        'place_name' => $place,
        'location' => $at === null ? null : Point::makeGeodetic($at[0], $at[1]),
        'location_kind' => $at === null ? null : $kind,
    ]);
}

function trace(Book $book): Journey
{
    return app(TraceJourney::class)->trace($book);
}

it('sin liberar no hay viaje: ni paradas, ni línea, ni km', function () {
    $journey = trace($this->book);

    expect($journey->stops)->toBe([])
        ->and($journey->line)->toBe([])
        ->and($journey->km)->toBeNull()
        ->and($journey->hasStarted())->toBeFalse();
});

it('con una sola parada no hay línea ni km', function () {
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');

    $journey = trace($this->book);

    expect($journey->stops)->toHaveCount(1)
        ->and($journey->stops[0]->placeName)->toBe('Parc de la Ciutadella')
        ->and($journey->stops[0]->segmentKm)->toBeNull()
        ->and($journey->line)->toBe([])
        ->and($journey->km)->toBeNull();
})->group('critico');

it('varias paradas en orden: la línea las une y los km son la suma de los tramos', function () {
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');
    stopAt($this->book, JournalEntryType::Caught, GIRONA, 'Girona', LocationKind::City);
    stopAt($this->book, JournalEntryType::Caught);
    stopAt($this->book, JournalEntryType::Released, PERPIGNAN, 'Gare de Perpignan');

    $journey = trace($this->book);
    [$first, $girona, $unknown, $perpignan] = $journey->stops;

    expect(array_map(fn ($stop) => $stop->number, $journey->stops))->toBe([1, 2, 3, 4])
        ->and($first->segmentKm)->toBeNull()
        ->and($girona->segmentKm)->toEqualWithDelta(84.2, 1.5)
        ->and($perpignan->segmentKm)->toEqualWithDelta(79.9, 1.5)
        ->and($journey->km)->toEqualWithDelta($girona->segmentKm + $perpignan->segmentKm, 0.01)
        ->and($journey->line)->toHaveCount(3)
        ->and($journey->line[0])->toEqualWithDelta(CIUTADELLA, 0.0001);
})->group('critico');

it('una captura sin decir dónde es una parada sin sitio: sale, pero no suma ni entra en la línea', function () {
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');
    stopAt($this->book, JournalEntryType::Caught);
    stopAt($this->book, JournalEntryType::Released, PERPIGNAN, 'Gare de Perpignan');

    $journey = trace($this->book);
    $unknown = $journey->stops[1];

    expect($unknown->hasPlace())->toBeFalse()
        ->and($unknown->kind)->toBeNull()
        ->and($unknown->segmentKm)->toBeNull()
        ->and($journey->stops[2]->segmentKm)->toEqualWithDelta($journey->km, 0.01)
        ->and($journey->line)->toHaveCount(2);
});

it('con una parada de solo la ciudad, los km son aproximados y la parada se marca como ciudad', function () {
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');
    stopAt($this->book, JournalEntryType::Caught, GIRONA, 'Girona', LocationKind::City);

    $journey = trace($this->book);

    expect($journey->stops[1]->kind)->toBe(LocationKind::City)
        ->and($journey->stops[1]->approximate)->toBeTrue()
        ->and($journey->approximate)->toBeTrue();
});

it('solo con sitios exactos, los km no son aproximados', function () {
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');
    stopAt($this->book, JournalEntryType::Released, PERPIGNAN, 'Gare de Perpignan');

    expect(trace($this->book)->approximate)->toBeFalse();
});

it('con el libro en una estantería, el viaje acaba en la última parada conocida', function () {
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');
    $marcos = User::factory()->create();
    $this->book->journalEntries()->create(['user_id' => $marcos->id, 'type' => JournalEntryType::Caught,
        'place_name' => 'Girona', 'location' => Point::makeGeodetic(...GIRONA), 'location_kind' => LocationKind::City]);
    $this->book->forceFill(['status' => BookStatus::OnShelf, 'current_holder_id' => $marcos->id])->save();

    $journey = trace($this->book);

    expect($journey->stops)->toHaveCount(2)
        ->and($journey->stops[1]->placeName)->toBe('Girona')
        ->and($journey->line)->toHaveCount(2)
        ->and($journey->isWithReader())->toBeTrue();
})->group('critico');

it('nunca dice quién ni la hora exacta: solo qué pasó, dónde y la franja', function () {
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');

    $stop = trace($this->book)->stops[0];

    expect(array_keys(get_object_vars($stop)))->not->toContain('user', 'user_id', 'by_guest', 'created_at')
        ->and($stop->moment->label())->not->toMatch('/\b([01]?\d|2[0-3]):[0-5]\d\b/');
})->group('critico');

it('las paradas de otros libros no se mezclan', function () {
    $other = Book::factory()->for(Work::factory())->create(['registered_by' => $this->lucia->id, 'current_holder_id' => $this->lucia->id]);
    stopAt($other, JournalEntryType::Released, PERPIGNAN, 'Gare de Perpignan');
    stopAt($this->book, JournalEntryType::Released, CIUTADELLA, 'Parc de la Ciutadella');

    expect(trace($this->book)->stops)->toHaveCount(1);
});
