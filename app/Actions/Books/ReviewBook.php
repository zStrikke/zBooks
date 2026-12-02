<?php

namespace App\Actions\Books;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reseñar un ejemplar (#221): solo mientras está en tu estantería y una vez por
 * persona y ejemplar, aunque la hayas borrado. Al liberarlo, la reseña se queda.
 */
class ReviewBook
{
    /**
     * @param  array{rating: int|string, body: string}  $data  validado (StoreReviewRequest)
     *
     * @throws AuthorizationException si ya no lo tiene en su estantería
     * @throws ValidationException si ya lo reseñó
     */
    public function review(User $user, Book $book, array $data): Review
    {
        return DB::transaction(function () use ($user, $book, $data): Review {
            // Bloquea la fila: no se reseña un libro que se está liberando a la vez
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);

            // Retirado (#224), aunque siga siendo su poseedor, ya no está en su estantería
            if (! $book->isOnShelfOf($user)) {
                throw new AuthorizationException;
            }

            if (self::alreadyReviewed($user, $book)) {
                throw ValidationException::withMessages(['review' => __('You have already reviewed this copy.')]);
            }

            return $book->reviews()->create([
                'user_id' => $user->id,
                'rating' => (int) $data['rating'],
                'body' => trim($data['body']),
            ]);
        });
    }

    /** También cuenta una reseña borrada: una por persona y ejemplar */
    public static function alreadyReviewed(User $user, Book $book): bool
    {
        return $book->reviews()->withTrashed()->where('user_id', $user->id)->exists();
    }
}
