<?php

namespace App\Actions\Moderation;

use App\Events\ReviewRemoved;
use App\Models\Contracts\Reportable;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ContentHidden;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Un moderador oculta un contenido a mano (#223, ADR-0021): se ve «oculto por un
 * moderador» y se cierran sus reportes pendientes. Si estaba oculto por reportes, lo
 * deja oculto y confirmado; si no, se avisa al autor, si es miembro (una sola vez).
 */
class HideContent
{
    /**
     * @throws AuthorizationException si no puede moderar
     */
    public function hide(User $moderator, Model&Reportable $content): void
    {
        throw_unless($moderator->canModerate(), AuthorizationException::class);

        DB::transaction(function () use ($moderator, $content): void {
            // Recarga y bloquea: puede haberse ocultado por reportes mientras tanto
            $content = $content->newQuery()->lockForUpdate()->findOrFail($content->getKey());
            if ($content->hiddenByModerator()) {
                return;
            }

            $wasHidden = $content->isHidden();
            $content->hide($moderator);
            $content->resolveReports();
            if (! $wasHidden) {
                self::announce($content);
            }
        });
    }

    /** Se acaba de ocultar: el aviso a su autor y, si es una reseña, ReviewRemoved (#266) */
    private static function announce(Model&Reportable $content): void
    {
        User::find($content->reportAuthorId())?->notify(new ContentHidden($content, byModerator: true));
        if ($content instanceof Review) {
            ReviewRemoved::dispatch($content);
        }
    }
}
