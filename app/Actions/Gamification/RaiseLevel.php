<?php

namespace App\Actions\Gamification;

use App\Enums\Level;
use App\Models\User;
use App\Notifications\LevelReached;

/**
 * Subir de nivel (#268) cuando cambian los puntos. Why this way: el nivel se guarda
 * (users.level) en lugar de calcularse de los puntos, porque solo sube: un nivel conseguido
 * no se pierde aunque luego bajen. Si salta varios de golpe, avisa del más alto.
 * La llama RecordPoints dentro de su transacción, con la fila del usuario ya
 * bloqueada por el cambio del total.
 */
class RaiseLevel
{
    public function raise(int $userId): void
    {
        $user = User::query()->find($userId);
        if ($user === null) {
            return;
        }

        $level = Level::for($user->points_total);
        if ($level->isAbove($user->level)) {
            $user->forceFill(['level' => $level])->save();
            $user->notify(new LevelReached($level));
        }
    }
}
