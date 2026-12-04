<?php

namespace App\View\Components;

use App\Enums\Level;
use App\Models\User;
use App\Notifications\LevelReached;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\Component;

/**
 * El aviso de un logro (#268) arriba de la página: «Ahora eres Liberador».
 * Sale la próxima vez que se carga una página y se borra al verlo: el aviso
 * no se guarda, el nivel sí. Si subió varios, el más alto.
 */
final class AchievementBanner extends Component
{
    public readonly ?Level $level;

    public function __construct()
    {
        $this->level = self::takeLevel();
    }

    public function shouldRender(): bool
    {
        return $this->level !== null;
    }

    public function render(): View
    {
        return view('components.achievement-banner', ['user' => auth()->user()]);
    }

    /** Recoge (y borra) los avisos de nivel pendientes del usuario y se queda con el más alto */
    private static function takeLevel(): ?Level
    {
        $user = auth()->user();
        // Sin verificar no puede abrir su ficha: el aviso espera a que se verifique
        if (! $user instanceof User || ! $user->hasVerifiedEmail()) {
            return null;
        }

        $notices = $user->unreadNotifications()->where('type', LevelReached::class)->get();
        // Se borran de una vez; si otra petición a la vez ya se los llevó, esta no los repite
        if ($notices->isEmpty() || DatabaseNotification::query()->whereKey($notices->modelKeys())->delete() === 0) {
            return null;
        }

        return $notices
            ->map(fn (DatabaseNotification $notice) => Level::tryFrom((string) ($notice->data['level'] ?? '')))
            ->filter()
            ->reduce(fn (?Level $best, Level $level) => $best === null || $level->isAbove($best) ? $level : $best);
    }
}
