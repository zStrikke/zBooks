<?php

namespace App\Models;

use App\Enums\ReportReason;
use App\Models\Contracts\Reportable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Un reporte de un contenido (#223, ADR-0021): uno por persona y contenido. Quién
 * reporta solo lo ven los moderadores. Cuenta mientras no se retire ni lo cierre un
 * moderador, y se conserva aunque se borre el contenido.
 *
 * @property string $reportable_type review, journal_entry o book (su nota)
 * @property int $reportable_id
 * @property int|null $user_id
 * @property ReportReason $reason
 * @property Carbon|null $withdrawn_at Retirado por quien lo hizo: deja de contar
 * @property Carbon|null $resolved_at Cerrado por un moderador (descartado o restaurado)
 */
class Report extends Model
{
    /** Limitador de reportar y retirar: 20 por minuto, con su propio contador */
    public const LIMITER = 'reports';

    protected $guarded = ['id'];

    /**
     * @return MorphTo<Model, $this>
     */
    public function reportable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /** El contenido reportado, también si se borró; null si ya no existe */
    public function content(): (Model&Reportable)|null
    {
        $content = $this->reportable;

        return $content instanceof Reportable ? $content : null;
    }

    /**
     * Quién reportó: solo lo ven los moderadores
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Los que cuentan para el umbral
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('withdrawn_at')->whereNull('resolved_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeWithdrawn(Builder $query): void
    {
        $query->whereNotNull('withdrawn_at');
    }

    /**
     * Los contenidos de la lista que $user tiene reportados (sin retirar), como «tipo:id»
     *
     * @return list<string>
     */
    public static function keysReportedBy(?User $user, Model&Reportable ...$contents): array
    {
        if ($user === null || $contents === []) {
            return [];
        }

        return self::query()->active()->where('user_id', $user->id)
            ->where(fn (Builder $q) => array_map(fn (Model&Reportable $c) => $q->orWhere(fn (Builder $one) => $one
                ->where('reportable_type', $c->getMorphClass())->where('reportable_id', $c->getKey())), $contents))
            ->get(['reportable_type', 'reportable_id'])
            ->map(fn (self $r) => "{$r->reportable_type}:{$r->reportable_id}")
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['reason' => ReportReason::class, 'withdrawn_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
