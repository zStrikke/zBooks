<?php

namespace App\Books;

use App\Enums\JournalEntryType;
use App\Models\Book;
use Illuminate\Support\Facades\DB;

/**
 * La geometría del viaje de un libro (#170), en PostGIS: la línea que une las
 * paradas con sitio (ST_MakeLine) y los km, su longitud sobre el esferoide
 * (ST_Length y ST_Distance sobre geography). En línea recta, no por carretera.
 */
class JourneyGeometry
{
    /** Las entradas del diario que son paradas del viaje */
    public const STOP_TYPES = [JournalEntryType::Released, JournalEntryType::Caught];

    /** Las paradas con sitio de un libro */
    private const LOCATED = 'FROM journal_entries
              WHERE book_id = ? AND location IS NOT NULL AND deleted_at IS NULL AND type IN (?, ?)';

    /**
     * Km de cada parada con sitio desde la anterior con sitio (la primera, null).
     *
     * @return array<int, float|null>
     */
    public function segmentsKm(Book $book): array
    {
        // Good for learning: LAG(location) OVER (ORDER BY id) es una función de ventana: en
        // cada fila da la ubicación de la fila anterior, así que cada tramo sale en una sola
        // consulta, sin bucles ni autojoins.
        $rows = DB::select(
            'SELECT id, ST_Distance(location, LAG(location) OVER (ORDER BY id)) / 1000 AS km '.self::LOCATED,
            $this->bindings($book),
        );

        return collect($rows)
            ->mapWithKeys(fn (object $r): array => [(int) $r->id => $r->km === null ? null : (float) $r->km])
            ->all();
    }

    /**
     * La línea que une las paradas con sitio y su longitud en km. Con menos de dos, ni línea ni km.
     *
     * @return array{0: list<array{0: float, 1: float}>, 1: float|null}
     */
    public function line(Book $book): array
    {
        // Good for learning: ST_MakeLine es un agregado (con su propio ORDER BY) y trabaja
        // con geometry; la línea se pasa a geography para que ST_Length mida en metros sobre
        // el esferoide. Con geometry en 4326, la longitud saldría en grados.
        $row = DB::selectOne(
            'SELECT COUNT(*) AS points,
                    ST_AsGeoJSON(ST_MakeLine(location::geometry ORDER BY id)) AS geojson,
                    ST_Length(ST_MakeLine(location::geometry ORDER BY id)::geography) / 1000 AS km '.self::LOCATED,
            $this->bindings($book),
        );

        if ($row === null || (int) $row->points < 2) {
            return [[], null];
        }

        /** @var array{coordinates: list<array{0: float, 1: float}>} $geojson */
        $geojson = json_decode((string) $row->geojson, true, flags: JSON_THROW_ON_ERROR);

        $line = array_map(fn (array $c): array => [(float) $c[1], (float) $c[0]], $geojson['coordinates']);

        return [$line, (float) $row->km];
    }

    /**
     * Los km del viaje de cada libro que registró alguien, en una sola consulta: para las
     * insignias (#269). Los libros con menos de dos paradas con sitio no salen.
     *
     * @return list<float>
     */
    public function kmOfBooksRegisteredBy(int $userId): array
    {
        $rows = DB::select(
            'SELECT ST_Length(ST_MakeLine(e.location::geometry ORDER BY e.id)::geography) / 1000 AS km
               FROM journal_entries e JOIN books b ON b.id = e.book_id
              WHERE b.registered_by = ? AND b.deleted_at IS NULL AND e.location IS NOT NULL AND e.deleted_at IS NULL AND e.type IN (?, ?)
              GROUP BY e.book_id HAVING COUNT(*) >= 2',
            [$userId, ...array_map(fn (JournalEntryType $t): string => $t->value, self::STOP_TYPES)],
        );

        return array_map(fn (object $r): float => (float) $r->km, $rows);
    }

    /** @return list<int|string> */
    private function bindings(Book $book): array
    {
        return [$book->id, ...array_map(fn (JournalEntryType $t): string => $t->value, self::STOP_TYPES)];
    }
}
