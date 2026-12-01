<?php

namespace App\Actions\Books;

use App\Books\Journey;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\Review;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lo que enseña la ficha pública de un ejemplar y su pestaña «Viaje» (#109, #171):
 * el diario en orden, dónde está, su recorrido y sus reseñas (#221), las más
 * recientes primero y las borradas también, para dejar su aviso. Nada dice quién lo registró ni
 * quién lo tiene (ADR-0010). La usará también la API (v0.11.0).
 */
class ShowBook
{
    public function __construct(private TraceJourney $tracer) {}

    /**
     * @return array{entries: Collection<int, JournalEntry>, whereabouts: JournalEntry|null, journey: Journey, reviews: Collection<int, Review>}
     */
    public function show(Book $book): array
    {
        return [
            'entries' => $book->journalEntries()->oldest('id')->get(),
            'whereabouts' => $book->whereabouts(),
            'journey' => $this->tracer->trace($book),
            'reviews' => $book->reviews()->withTrashed()->latest('id')->get(),
        ];
    }
}
