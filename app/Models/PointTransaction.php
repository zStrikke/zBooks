<?php

namespace App\Models;

use App\Enums\PointAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Un movimiento del libro de cuentas de puntos (#267, ADR-0004). Inmutable: se
 * crea y nunca se edita ni se borra (las correcciones son movimientos negativos);
 * solo se van, en la base de datos, con la cuenta.
 *
 * @property int $id
 * @property int $user_id
 * @property PointAction $action
 * @property int $points
 * @property string $subject_type
 * @property int $subject_id
 * @property string $idempotency_key
 * @property Carbon $created_at
 */
class PointTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los movimientos de puntos no se editan: se corrigen con otro negativo.'));
        static::deleting(fn () => throw new LogicException('Los movimientos de puntos no se borran: se corrigen con otro negativo.'));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    protected function casts(): array
    {
        return ['action' => PointAction::class];
    }
}
