<?php

namespace App\Actions\Moderation;

use App\Events\ReviewRestored;
use App\Models\Contracts\Reportable;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Un moderador restaura un contenido oculto (#223, ADR-0021): vuelve a verse, se
 * cierran sus reportes y ya no se oculta solo por más reportes.
 */
class RestoreContent
{
    /**
     * @throws AuthorizationException si no puede moderar
     */
    public function restore(User $moderator, Model&Reportable $content): void
    {
        throw_unless($moderator->canModerate(), AuthorizationException::class);

        DB::transaction(function () use ($content): void {
            $content = $content->newQuery()->lockForUpdate()->findOrFail($content->getKey());
            $wasHidden = $content->isHidden();
            $content->unhide();
            $content->resolveReports();
            if ($wasHidden && $content instanceof Review) {
                ReviewRestored::dispatch($content);
            }
        });
    }
}
