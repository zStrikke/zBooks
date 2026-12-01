<?php

namespace App\Http\Requests\Books;

use App\Models\Review;
use App\Models\User;

/**
 * Corregir mi reseña (#221): solo en los minutos siguientes a escribirla
 * (ReviewPolicy). Sin reseña propia, 404.
 */
class UpdateReviewRequest extends BookRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->review()) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return StoreReviewRequest::reviewRules();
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
