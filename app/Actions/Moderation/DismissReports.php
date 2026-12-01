<?php

namespace App\Actions\Moderation;

use App\Models\Contracts\Reportable;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

/**
 * Un moderador descarta los reportes de un contenido que se ve (#223): dejan de contar
 * y el contenido no cambia. Los reportes nuevos vuelven a contar (decisión del PO).
 * También para un contenido borrado, para que sus reportes no se queden pendientes.
 */
class DismissReports
{
    /**
     * @throws AuthorizationException si no puede moderar
     */
    public function dismiss(User $moderator, Model&Reportable $content): void
    {
        throw_unless($moderator->canModerate(), AuthorizationException::class);

        $content->resolveReports();
    }
}
