<?php

namespace App\Http\Requests\Books;

use App\Http\Requests\Concerns\AcceptsPhoto;
use App\Models\Review;
use App\Models\User;

/**
 * Corregir mi reseña (#221): solo en los minutos siguientes a escribirla
 * (ReviewPolicy). Sin reseña propia, 404. La foto (#249), con las reglas de
 * publicarla: una nueva la sustituye y `remove_photo` la quita.
 */
class UpdateReviewRequest extends BookRequest
{
    use AcceptsPhoto;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->review()) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...StoreReviewRequest::reviewRules(),
            'photo' => self::photoRules(),
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    /** La reseña de quien la corrige en este ejemplar */
    public function review(): Review
    {
        $user = $this->user();
        $review = $user instanceof User ? Review::ownOf($user, $this->book()) : null;
        abort_if($review === null, 404);

        return $review;
    }
}
