<?php

namespace App\Models\Concerns;

use App\Models\Like;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Lo común de un contenido que se puede marcar (#271). Si se oculta o se borra,
 * los likes se conservan, pero no se ven ni se pueden marcar.
 */
trait HasLikes
{
    /** @return MorphMany<Like, $this> */
    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function likeAuthorId(): ?int
    {
        return $this->user_id;
    }
}
