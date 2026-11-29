<?php

namespace App\Actions\Books;

use App\Books\NearbyBook;
use App\Enums\BookStatus;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\UserZone;
use Illuminate\Support\Facades\DB;

/**
 * Libros cerca (#172): los liberados cuya última ubicación (ADR-0018) es un punto
 * dentro del radio de la zona (ST_DWithin sobre geography), del más cerca al más
 * lejos. Los de una estantería o en manos de un lector no salen: no se pueden coger.
 */
class FindNearbyBooks
{
    /** Las últimas ubicaciones de los libros liberados que caen en la zona, con su distancia */
    private const SQL = <<<'SQL'
        WITH latest AS (
            SELECT DISTINCT ON (book_id) id, book_id, location, location_kind
              FROM journal_entries
             WHERE location IS NOT NULL AND deleted_at IS NULL
             ORDER BY book_id, id DESC
        ), zone AS (
            SELECT ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography AS center
        )
        SELECT latest.id AS entry_id, latest.book_id, ST_Distance(latest.location, zone.center) / 1000 AS km
          FROM latest
          JOIN books ON books.id = latest.book_id AND books.status = ? AND books.deleted_at IS NULL
         CROSS JOIN zone
         WHERE latest.location_kind = ? AND ST_DWithin(latest.location, zone.center, ?)
         ORDER BY km, latest.book_id
        SQL;

    /**
     * @return list<NearbyBook>
     */
    public function near(UserZone $zone): array
    {
        $rows = DB::select(self::SQL, [
            $zone->location->getLongitude(), $zone->location->getLatitude(),
            BookStatus::Released->value, LocationKind::Point->value, $zone->radius_m,
        ]);
        $entries = JournalEntry::whereIn('id', array_column($rows, 'entry_id'))->get()->keyBy('id');
        $books = Book::with('work')->whereIn('id', array_column($rows, 'book_id'))->get()->keyBy('id');

        return array_map(fn (object $row): NearbyBook => self::nearby($books[$row->book_id], $entries[$row->entry_id], (float) $row->km), $rows);
    }

    private static function nearby(Book $book, JournalEntry $entry, float $km): NearbyBook
    {
        return new NearbyBook(
            book: $book,
            placeName: (string) $entry->place_name,
            latitude: (float) $entry->location?->getLatitude(),
            longitude: (float) $entry->location?->getLongitude(),
            moment: $entry->moment(),
            distanceKm: $km,
        );
    }
}
