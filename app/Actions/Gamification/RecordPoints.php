<?php

namespace App\Actions\Gamification;

use App\Enums\PointAction;
use App\Models\PointTransaction;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Apuntar puntos en el libro de cuentas (#267, ADR-0004). La clave de idempotencia
 * hace que un reintento de la cola, o una segunda captura del mismo ejemplar, no
 * sume otra vez: si ya existe, no se apunta nada. El total de users.points_total
 * se mueve en la misma transacción que el movimiento.
 */
class RecordPoints
{
    public function __construct(private RaiseLevel $levels = new RaiseLevel) {}

    /**
     * @param  int|null  $points  lo que vale; si no se dice, lo de la configuración
     * @return bool false si esa clave ya estaba apuntada
     */
    public function record(int $userId, PointAction $action, Model $subject, string $key, ?int $points = null): bool
    {
        $points ??= $action->points();

        return DB::transaction(function () use ($userId, $action, $subject, $key, $points): bool {
            // Good for learning: insertOrIgnore es un INSERT … ON CONFLICT DO NOTHING contra
            // el índice único de idempotency_key y devuelve las filas insertadas. Comprobar
            // antes si existe y luego insertar dejaría un hueco entre los dos pasos para un
            // reintento simultáneo de la cola.
            $inserted = PointTransaction::query()->insertOrIgnore([
                'user_id' => $userId,
                'action' => $action->value,
                'points' => $points,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'idempotency_key' => $key,
                'created_at' => now(),
            ]);
            if ($inserted === 1) {
                // Good for learning: increment() es un UPDATE … SET points_total = points_total + ?,
                // atómico, sin leer el total en PHP. Además deja bloqueada la fila del usuario
                // hasta el commit, y RaiseLevel cuenta con ello.
                User::query()->whereKey($userId)->increment('points_total', $points);
                $this->levels->raise($userId);
            }

            return $inserted === 1;
        });
    }

    /**
     * Why this way: cuadrar los puntos de una reseña con cómo está ahora (#267), en lugar
     * de sumar o restar según el evento: la cola no garantiza el orden. si se ve, suma lo que
     * vale publicarla; borrada u oculta, nada. No mira qué evento llegó, sino el estado,
     * releído bajo bloqueo: da igual el orden, los reintentos o si cambió la configuración.
     */
    public function reconcileReview(Review $review): void
    {
        DB::transaction(function () use ($review): void {
            $review = Review::withTrashed()->find($review->id);
            if ($review === null || $review->user_id === null) {
                return;
            }
            // Bloquea al autor: dos ajustes a la vez no ven el mismo saldo
            User::query()->lockForUpdate()->find($review->user_id);
            $this->adjustReview($review);
        });
    }

    private function adjustReview(Review $review): void
    {
        $visible = ! $review->trashed() && ! $review->isHidden();
        $movements = PointTransaction::query()->where('user_id', $review->user_id)->whereMorphedTo('subject', $review);

        // Aún sin puntos: se dan solo si se ve (oculta antes de que llegara la cola, al restaurarla)
        if (! $movements->clone()->exists()) {
            if ($visible) {
                $this->record($review->user_id, PointAction::ReviewPublished, $review, "review_published:{$review->id}");
            }

            return;
        }

        $difference = ($visible ? $this->published($review) : 0) - (int) $movements->clone()->sum('points');
        if ($difference !== 0) {
            $this->correct($review, $difference, $movements);
        }
    }

    /**
     * Un movimiento que corrige el saldo de la reseña; cada vuelta (quitar, restaurar), su clave
     *
     * @param  Builder<PointTransaction>  $movements
     */
    private function correct(Review $review, int $difference, Builder $movements): void
    {
        $action = $difference < 0 ? PointAction::ReviewRemoved : PointAction::ReviewRestored;
        $round = $movements->clone()->where('action', $action->value)->count() + 1;
        $this->record((int) $review->user_id, $action, $review, "{$action->value}:{$review->id}:{$round}", $difference);
    }

    /** Lo que dio al publicarse: restaurarla devuelve eso, aunque luego cambiara la configuración */
    private function published(Review $review): int
    {
        return (int) PointTransaction::query()->whereMorphedTo('subject', $review)
            ->where('action', PointAction::ReviewPublished->value)->value('points');
    }
}
