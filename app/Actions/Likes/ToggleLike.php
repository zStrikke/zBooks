<?php

namespace App\Actions\Likes;

use App\Events\LikeToggled;
use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Marcar o quitar «Me ha servido» / 👍 (#271): solo un miembro verificado, en lo
 * que no escribió él y mientras se vea. Uno por persona (índice único); sin puntos.
 * Lanza LikeToggled tras el commit, para el aviso en directo de la v0.9.0.
 */
class ToggleLike
{
    /**
     * Why this way: deja el contenido marcado ($like) o sin marcar, sea cual sea su estado,
     * en lugar de invertirlo: un clic en una
     * pestaña vieja no hace lo contrario de lo que enseña el botón. El evento sale solo si cambia.
     *
     * @return bool si queda marcado
     *
     * @throws AuthorizationException si no puede marcarlo
     */
    public function set(User $user, Review|JournalEntry $content, bool $like): bool
    {
        if (! $user->hasVerifiedEmail() || $content->likeAuthorId() === $user->id || ! $content->isLikeable()) {
            throw new AuthorizationException;
        }

        DB::transaction(function () use ($user, $content, $like): void {
            $changed = $like
                ? $content->likes()->insertOrIgnore([['user_id' => $user->id, 'likeable_type' => $content->getMorphClass(), 'likeable_id' => $content->getKey(), 'created_at' => now()]]) === 1
                : $content->likes()->where('user_id', $user->id)->delete() > 0;
            if ($changed) {
                LikeToggled::dispatch($user, $content, $like);
            }
        });

        return $like;
    }

    /** Lo contrario de lo que hay ahora (para los tests y quien no sepa el estado) */
    public function toggle(User $user, Review|JournalEntry $content): bool
    {
        return $this->set($user, $content, ! $content->likes()->where('user_id', $user->id)->exists());
    }
}
