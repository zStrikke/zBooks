<?php

namespace App\Books;

use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Privacy\PublicMoment;

/**
 * Una parada del viaje de un libro (#170): qué pasó, dónde y cuándo, en franja.
 * Nunca quién (ADR-0010). Sin sitio (una captura sin decir dónde), no tiene
 * coordenadas ni tramo.
 */
readonly class JourneyStop
{
    public function __construct(
        /** Su posición en el viaje, contando también las paradas sin sitio */
        public int $number,
        /** La entrada del diario, para la columna «Quién» del diario (authorFor, ADR-0010) */
        public int $entryId,
        public JournalEntryType $type,
        public ?string $placeName,
        public ?LocationKind $kind,
        public ?float $latitude,
        public ?float $longitude,
        public PublicMoment $moment,
        /** Km en línea recta desde la parada con sitio anterior; null en la primera y en las sin sitio */
        public ?float $segmentKm,
        /** El tramo empieza o acaba en una parada de solo la ciudad */
        public bool $approximate,
    ) {}

    public function hasPlace(): bool
    {
        return $this->kind !== null;
    }
}
