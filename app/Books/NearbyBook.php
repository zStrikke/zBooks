<?php

namespace App\Books;

use App\Models\Book;
use App\Privacy\PublicMoment;

/**
 * Un libro liberado cerca de Mi zona (#172): dónde se dejó, cuándo (en franja) y a
 * qué distancia del centro de la zona. Nunca quién lo dejó (ADR-0010).
 */
readonly class NearbyBook
{
    public function __construct(
        public Book $book,
        public string $placeName,
        public float $latitude,
        public float $longitude,
        public PublicMoment $moment,
        /** En línea recta desde el centro de la zona */
        public float $distanceKm,
    ) {}
}
