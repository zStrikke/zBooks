<?php

namespace App\Actions\Books;

use App\Books\Journey;
use App\Books\WorkRating;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lo que enseña la ficha pública de un ejemplar y su pestaña «Viaje» (#109, #171):
 * el diario en orden, dónde está, su recorrido y sus reseñas (#221), las más
 * recientes primero y las borradas también, para dejar su aviso. Nada dice quién lo registró ni
 * quién lo tiene (ADR-0010). Con las reseñas, la media de su obra (#222). La usará también la API (v0.11.0).
 */
class ShowBook
{
    public function __construct(private TraceJourney $tracer, private RateWork $rater) {}

    /**
     * @return array{entries: Collection<int, JournalEntry>, whereabouts: JournalEntry|null, journey: Journey, readers: int, reviews: Collection<int, Review>, rating: WorkRating|null}
     */
    public function show(Book $book, bool $withReviews = true, ?User $viewer = null): array
    {
        return [
            'entries' => $book->journalEntries()->oldest('id')->tap(fn ($q) => self::withLikes($q, $viewer))->get(),
            'whereabouts' => $book->whereabouts(),
            'journey' => $this->tracer->trace($book),
            // A cuántos lectores ha llegado (#270), sin decir quién
            'readers' => $book->readersCount(),
            // La pestaña «Viaje» no las enseña: ni se cargan ni se calcula la media
            'reviews' => $withReviews ? $book->reviews()->withTrashed()->latest('id')->tap(fn ($q) => self::withLikes($q, $viewer))->get() : new Collection,
            'rating' => $withReviews ? $this->rater->rate($book->work) : null,
        ];
    }

    /**
     * Los «Me ha servido» y 👍 de cada uno (#271), ya contados, y si los ha marcado quien mira:
     * el botón no hace una consulta por reseña o comentario
     *
     * @param  Builder<Review>|Builder<JournalEntry>|HasMany<Review, Book>|HasMany<JournalEntry, Book>  $query
     */
    private static function withLikes(Builder|HasMany $query, ?User $viewer): void
    {
        $query->withCount('likes')->withExists(['likes as liked' => fn ($likes) => $likes->where('user_id', $viewer->id ?? 0)]);
    }
}
