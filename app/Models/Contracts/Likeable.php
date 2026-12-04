<?php

namespace App\Models\Contracts;

use App\Models\Like;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Un contenido que se puede marcar (#271): una reseña («Me ha servido») o un
 * comentario del diario (👍). Lo común está en Concerns\HasLikes.
 */
interface Likeable
{
    /** @return MorphMany<Like, covariant Model> */
    public function likes(): MorphMany;

    /** Quién lo escribió: no puede marcar lo suyo */
    public function likeAuthorId(): ?int;

    /** Si ahora mismo se puede marcar: se ve y tiene algo que marcar */
    public function isLikeable(): bool;
}
