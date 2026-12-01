<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

/**
 * Qué hace el autor con su reseña (#221): corregirla solo los primeros minutos
 * y borrarla cuando quiera, aunque ya no tenga el libro.
 */
class ReviewPolicy
{
    public function update(User $user, Review $review): bool
    {
        return $review->isBy($user) && $review->isEditable();
    }

    public function delete(User $user, Review $review): bool
    {
        return $review->isBy($user) && ! $review->trashed();
    }
}
