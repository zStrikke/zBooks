<?php

namespace App\View\Composers;

use App\Models\User;
use App\Users\ProfileStats;
use Illuminate\View\View;

/**
 * Lo que necesita la cabecera con sesión (#95, #317): las cifras del menú y Mi zona.
 * El menú de escritorio y el panel de móvil lo enseñan los dos; se calcula una vez aquí,
 * y los @include de la cabecera lo heredan.
 *
 * Good for learning: un view composer prepara datos para una vista concreta cada vez que
 * se pinta, sin que cada controlador tenga que pasarlos. Así la vista solo pinta.
 */
final class HeaderComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return;
        }

        $view->with([
            'menuStats' => ProfileStats::for($user),
            // La propiedad, no homeZone(): queda cargada en el usuario de la sesión
            'menuZone' => $user->homeZone,
        ]);
    }
}
