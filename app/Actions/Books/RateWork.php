<?php

namespace App\Actions\Books;

use App\Books\WorkRating;
use App\Models\Book;
use App\Models\Review;
use App\Models\Work;

/**
 * La valoración media de una obra (#222), con las reseñas de todos sus ejemplares.
 * Las borradas no cuentan (soft delete), ni las de un ejemplar borrado, que ya no existe;
 * ni las ocultas por reportes o por un moderador (#223).
 * La usará también la API (v0.12.0).
 */
class RateWork
{
    public function rate(Work $work): ?WorkRating
    {
        $row = Review::query()
            ->whereIn('book_id', Book::query()->select('id')->where('work_id', $work->id))
            ->whereNull('hidden_at')
            ->toBase()
            ->selectRaw('avg(rating) as average, count(*) as reviews, count(distinct book_id) as copies')
            ->first();

        if ($row === null || (int) $row->reviews === 0) {
            return null;
        }

        return new WorkRating((float) $row->average, (int) $row->reviews, (int) $row->copies);
    }
}
