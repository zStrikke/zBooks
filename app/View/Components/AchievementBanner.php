<?php

namespace App\View\Components;

use App\Enums\Badge;
use App\Enums\Level;
use App\Models\User;
use App\Notifications\BadgeEarned;
use App\Notifications\LevelReached;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * El aviso de los logros (#268, #269) arriba de la página: «Ahora eres Liberador»
 * y «Has conseguido la insignia Primer vuelo». Sale la próxima vez que se carga una
 * página y se borra al verlo: el aviso no se guarda, el logro sí.
 */
final class AchievementBanner extends Component
{
    public readonly ?Level $level;

    /** @var list<Badge> */
    public readonly array $badges;

    public function __construct()
    {
        $notices = self::take();
        $this->level = self::highestLevel($notices);
        $earned = $notices->map(fn (DatabaseNotification $n) => Badge::tryFrom((string) ($n->data['badge'] ?? '')))->filter()->all();
        // En el orden de las insignias, no en el que salen de la base de datos
        $this->badges = array_values(array_filter(Badge::cases(), fn (Badge $badge) => in_array($badge, $earned, true)));
    }

    public function shouldRender(): bool
    {
        return $this->level !== null || $this->badges !== [];
    }

    public function render(): View
    {
        return view('components.achievement-banner', ['user' => auth()->user(), 'badgeNames' => $this->badgeNames()]);
    }

    /** «Primer vuelo», «Primer vuelo y Trotamundos»… */
    private function badgeNames(): string
    {
        $names = array_map(fn (Badge $badge) => $badge->label(), $this->badges);
        $last = array_pop($names);

        return $names === [] ? (string) $last : implode(', ', $names).' '.__('and').' '.$last;
    }

    /**
     * Recoge (y borra de una vez) los avisos de logros pendientes. Sin el email verificado
     * no puede abrir su ficha: esperan. Si otra petición a la vez ya se los llevó, nada.
     *
     * @return Collection<int, DatabaseNotification>
     */
    private static function take(): Collection
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $user->hasVerifiedEmail()) {
            return collect();
        }

        $notices = $user->unreadNotifications()->whereIn('type', [LevelReached::class, BadgeEarned::class])->get();
        if ($notices->isEmpty() || DatabaseNotification::query()->whereKey($notices->modelKeys())->delete() === 0) {
            return collect();
        }

        return $notices;
    }

    /** @param  Collection<int, DatabaseNotification>  $notices */
    private static function highestLevel(Collection $notices): ?Level
    {
        return $notices
            ->map(fn (DatabaseNotification $notice) => Level::tryFrom((string) ($notice->data['level'] ?? '')))
            ->filter()
            ->reduce(fn (?Level $best, Level $level) => $best === null || $level->isAbove($best) ? $level : $best);
    }
}
