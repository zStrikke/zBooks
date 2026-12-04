<?php

namespace App\Models;

use App\Enums\Badge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Una insignia conseguida (#269). Nunca se pierde: no se edita ni se borra,
 * salvo con la cuenta. Sin el libro que la dio (ADR-0010).
 *
 * @property int $id
 * @property int $user_id
 * @property Badge $badge
 * @property Carbon $earned_at
 */
class UserBadge extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['badge' => Badge::class, 'earned_at' => 'datetime'];
    }
}
