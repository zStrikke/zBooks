<?php

namespace App\Actions\Books;

use App\Events\ReviewPublished;
use App\Images\PhotoUpload;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Reseñar un ejemplar (#221): solo mientras está en tu estantería y una vez por
 * persona y ejemplar, aunque la hayas borrado. Al liberarlo, la reseña se queda.
 * Con una foto opcional (#226), reducida y sin EXIF, en el disco privado.
 */
class ReviewBook
{
    /**
     * @param  array{rating: int|string, body: string, photo?: UploadedFile|null}  $data  validado (StoreReviewRequest)
     *
     * @throws AuthorizationException si ya no lo tiene en su estantería
     * @throws ValidationException si ya lo reseñó o la foto no se puede leer
     */
    public function review(User $user, Book $book, array $data): Review
    {
        // La foto se procesa antes, fuera de la transacción (es lo lento); si la reseña no se crea, se borra
        $photo = PhotoUpload::store($data['photo'] ?? null, 'reviews');

        try {
            return DB::transaction(fn (): Review => $this->create($user, $book, [...$data, 'photo' => $photo]));
        } catch (Throwable $e) {
            PhotoUpload::discard($photo);
            throw $e;
        }
    }

    /**
     * @param  array{rating: int|string, body: string, photo: string|null}  $data
     */
    private function create(User $user, Book $book, array $data): Review
    {
        $book = self::lockReviewable($user, $book);

        $review = $book->reviews()->create([
            'user_id' => $user->id,
            'rating' => (int) $data['rating'],
            'body' => trim($data['body']),
            'photo' => $data['photo'],
        ]);
        ReviewPublished::dispatch($review);

        return $review;
    }

    /**
     * Bloquea la fila (no se reseña un libro que se está liberando a la vez) y comprueba
     * que lo tiene en su estantería y no lo ha reseñado ya.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    private static function lockReviewable(User $user, Book $book): Book
    {
        $book = Book::query()->lockForUpdate()->findOrFail($book->id);

        // Retirado (#224), aunque siga siendo su poseedor, ya no está en su estantería
        if (! $book->isOnShelfOf($user)) {
            throw new AuthorizationException;
        }

        if (self::alreadyReviewed($user, $book)) {
            throw ValidationException::withMessages(['review' => __('You have already reviewed this copy.')]);
        }

        return $book;
    }

    /** También cuenta una reseña borrada: una por persona y ejemplar */
    public static function alreadyReviewed(User $user, Book $book): bool
    {
        return $book->reviews()->withTrashed()->where('user_id', $user->id)->exists();
    }
}
