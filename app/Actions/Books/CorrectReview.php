<?php

namespace App\Actions\Books;

use App\Images\PhotoUpload;
use App\Models\Review;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Corregir mi reseña (#221) en los minutos siguientes a escribirla (ReviewPolicy).
 * Con la foto (#249): cambiarla, quitarla o añadir una. La anterior se borra del
 * disco solo cuando la reseña ya se ha guardado sin ella.
 */
class CorrectReview
{
    /**
     * @param  array{rating: int|string, body: string, photo?: UploadedFile|null, remove_photo?: bool|string|null}  $data  validado (UpdateReviewRequest)
     *
     * @throws ValidationException si la foto nueva no se puede leer
     */
    public function correct(Review $review, array $data): Review
    {
        // La foto se procesa antes, fuera de la transacción (es lo lento); si no se guarda, se borra
        $new = PhotoUpload::store($data['photo'] ?? null, 'reviews');

        try {
            $old = DB::transaction(fn (): ?string => $this->update($review, $data, $new));
        } catch (Throwable $e) {
            PhotoUpload::discard($new);
            throw $e;
        }

        if ($review->photo !== $old) {
            PhotoUpload::discard($old);
        }

        return $review;
    }

    /**
     * Bloquea la fila: dos correcciones a la vez no se quedan con la misma foto anterior
     *
     * @param  array{rating: int|string, body: string, remove_photo?: bool|string|null}  $data
     * @return string|null La foto que tenía
     */
    private function update(Review $review, array $data, ?string $new): ?string
    {
        $old = Review::query()->lockForUpdate()->findOrFail($review->id)->photo;
        $remove = (bool) ($data['remove_photo'] ?? false);

        $review->update([
            'rating' => (int) $data['rating'],
            'body' => trim($data['body']),
            'photo' => $new ?? ($remove ? null : $old),
        ]);

        return $old;
    }
}
