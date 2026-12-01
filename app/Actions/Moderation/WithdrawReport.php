<?php

namespace App\Actions\Moderation;

use App\Models\Contracts\Reportable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Retirar mi reporte (#223): deja de contar para el umbral, pero se conserva. Si el
 * contenido ya se ocultó, sigue oculto hasta que lo revise un moderador.
 */
class WithdrawReport
{
    public function withdraw(User $user, Model&Reportable $content): void
    {
        $content->reports()->where('user_id', $user->id)->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);
    }
}
