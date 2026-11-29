<?php

namespace App\Actions\Books;

use App\Books\Journey;
use App\Books\JourneyGeometry;
use App\Books\JourneyStop;
use App\Enums\BookStatus;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\JournalEntry;
use Illuminate\Support\Collection;

/**
 * Recorrido de un libro (#170): lo lee del diario (ADR-0018), sin guardar nada.
 *
 * Las paradas son las liberaciones y las capturas, en orden; la línea y los km
 * los calcula PostGIS (JourneyGeometry). Una captura sin decir dónde es una
 * parada sin sitio: sale, pero no suma.
 */
class TraceJourney
{
    public function __construct(private JourneyGeometry $geometry) {}

    public function trace(Book $book): Journey
    {
        $entries = $book->journalEntries()->whereIn('type', JourneyGeometry::STOP_TYPES)->oldest('id')->get();
        $segments = $this->geometry->segmentsKm($book);
        [$line, $km] = $this->geometry->line($book);
        $stops = $this->stops($entries, $segments);

        return new Journey(
            stops: $stops,
            line: $line,
            km: $km,
            approximate: $entries->contains('location_kind', LocationKind::City),
            withReader: $book->status === BookStatus::OnShelf,
        );
    }

    /**
     * @param  Collection<int, JournalEntry>  $entries
     * @param  array<int, float|null>  $segments  id de la entrada → km desde la anterior con sitio
     * @return list<JourneyStop>
     */
    private function stops(Collection $entries, array $segments): array
    {
        $stops = [];
        $previousKind = null;
        foreach ($entries->values() as $i => $entry) {
            $stops[] = $this->stop($i + 1, $entry, $segments[$entry->id] ?? null, $previousKind);
            $previousKind = $entry->location_kind ?? $previousKind;
        }

        return $stops;
    }

    /** $previousKind: el tipo de sitio de la parada con sitio anterior, para saber si el tramo es aproximado */
    private function stop(int $number, JournalEntry $entry, ?float $segmentKm, ?LocationKind $previousKind): JourneyStop
    {
        $kind = $entry->location_kind;
        $segmentKm = $kind === null ? null : $segmentKm;

        return new JourneyStop(
            number: $number,
            entryId: $entry->id,
            type: $entry->type,
            placeName: $kind === null ? null : $entry->place_name,
            kind: $kind,
            latitude: $entry->location?->getLatitude(),
            longitude: $entry->location?->getLongitude(),
            moment: $entry->moment(),
            segmentKm: $segmentKm,
            approximate: $segmentKm !== null && in_array(LocationKind::City, [$kind, $previousKind], true),
        );
    }
}
