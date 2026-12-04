<?php

namespace App\Actions\Gamification;

use App\Enums\Badge;
use App\Models\User;
use App\Models\UserBadge;
use App\Notifications\BadgeEarned;

/**
 * Dar las insignias que alguien ya cumple (#269), de entre las que se le piden.
 * Una vez conseguida no se pierde ni se vuelve a dar: la tabla tiene una por
 * persona y tipo, y un reintento de la cola no la duplica ni repite el aviso.
 */
class AwardBadges
{
    public function __construct(private BadgeCriteria $criteria) {}

    public function check(?int $userId, Badge ...$badges): void
    {
        $user = $userId === null ? null : User::query()->find($userId);
        if ($user === null) {
            return;
        }

        $owned = $user->badges()->pluck('badge')->all();
        $criteria = $this->criteria->fresh();
        foreach ($badges as $badge) {
            if (! in_array($badge, $owned, true) && $criteria->meets($user, $badge) && $this->award($user, $badge)) {
                $user->notify(new BadgeEarned($badge));
            }
        }
    }

    /** @return bool false si ya la tenía (otra petición a la vez) */
    private function award(User $user, Badge $badge): bool
    {
        return UserBadge::query()->insertOrIgnore(['user_id' => $user->id, 'badge' => $badge->value, 'earned_at' => now()]) === 1;
    }
}
