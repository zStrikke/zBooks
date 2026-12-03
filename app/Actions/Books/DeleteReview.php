<?php

namespace App\Actions\Books;

use App\Events\ReviewRemoved;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

/**
 * Su autor borra la reseña (#221): queda «Reseña borrada por el usuario» y se
 * conserva para moderar (SoftDeletes). Lanza ReviewRemoved (#266, ADR-0023).
 * Quién puede borrarla lo decide la Policy en el controlador.
 */
class DeleteReview
{
    public function delete(Review $review): void
    {
        DB::transaction(function () use ($review): void {
            // Recarga y bloquea: dos envíos a la vez no la borran (ni lanzan el evento) dos veces
            $review = Review::withTrashed()->lockForUpdate()->findOrFail($review->id);
            if ($review->trashed()) {
                return;
            }

            $review->delete();
            ReviewRemoved::dispatch($review);
        });
    }
}
