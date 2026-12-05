<?php

namespace App\Actions\Moderation;

use App\Enums\ReportReason;
use App\Events\ReviewRemoved;
use App\Models\Contracts\Reportable;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ContentHidden;
use App\Settings\ModerationSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Reportar un contenido (#223, ADR-0021): una reseña, un comentario del diario o la
 * nota de un libro. Uno por persona y contenido (repetir solo cambia el motivo, y
 * vuelve a contar si lo había retirado o un moderador lo descartó), nunca lo propio. Al llegar al umbral de la
 * configuración se oculta solo y se avisa al autor si es miembro; lo que restauró un
 * moderador ya no se oculta solo. La usará también la API (v0.11.0).
 */
class ReportContent
{
    public function __construct(private ModerationSettings $settings) {}

    /**
     * @throws AuthorizationException si es suyo
     */
    public function report(User $user, Model&Reportable $content, ReportReason $reason): Report
    {
        if ($content->reportAuthorId() === $user->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($user, $content, $reason): Report {
            // Bloquea el contenido: dos reportes a la vez no lo ocultan dos veces
            $content = $content->newQuery()->lockForUpdate()->findOrFail($content->getKey());
            // Good for learning: updateOrCreate busca por el primer array (persona) y actualiza
            // con el segundo; con el índice único en BD, repetir el reporte no duplica filas.
            $report = $content->reports()->updateOrCreate(['user_id' => $user->id], ['reason' => $reason, 'withdrawn_at' => null, 'resolved_at' => null]);
            $this->hideIfOverThreshold($content);

            return $report;
        });
    }

    private function hideIfOverThreshold(Model&Reportable $content): void
    {
        if ($content->isHidden() || $content->wasRestored()) {
            return;
        }
        if ($content->reports()->active()->count() < $this->settings->report_threshold) {
            return;
        }

        $content->hide();
        $author = User::find($content->reportAuthorId());
        $author?->notify(new ContentHidden($content));
        if ($content instanceof Review) {
            ReviewRemoved::dispatch($content);
        }
    }
}
