<?php

namespace App\Models\Concerns;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Lo común de un contenido reportable (#223): sus reportes y su estado de moderación,
 * en las columnas hidden_at, hidden_by_id y restored_at. Un modelo con otro prefijo
 * (la nota del libro: note_) lo dice en moderationPrefix().
 */
trait HasReports
{
    public function initializeHasReports(): void
    {
        $this->mergeCasts([$this->moderationColumn('hidden_at') => 'datetime', $this->moderationColumn('restored_at') => 'datetime']);
    }

    /**
     * @return MorphMany<Report, $this>
     */
    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function isHidden(): bool
    {
        return $this->getAttribute($this->moderationColumn('hidden_at')) !== null;
    }

    public function wasRestored(): bool
    {
        return $this->getAttribute($this->moderationColumn('restored_at')) !== null;
    }

    public function hiddenByModerator(): bool
    {
        return $this->isHidden() && $this->getAttribute($this->moderationColumn('hidden_by_id')) !== null;
    }

    public function hide(?User $moderator = null): void
    {
        $this->forceFill([
            $this->moderationColumn('hidden_at') => now(),
            $this->moderationColumn('hidden_by_id') => $moderator?->id,
        ])->save();
    }

    /** No se llama restore(): ese es el de SoftDeletes */
    public function unhide(): void
    {
        $this->forceFill([
            $this->moderationColumn('hidden_at') => null,
            $this->moderationColumn('hidden_by_id') => null,
            $this->moderationColumn('restored_at') => now(),
        ])->save();
    }

    public function resolveReports(): void
    {
        $this->reports()->active()->update(['resolved_at' => now()]);
    }

    protected function moderationPrefix(): string
    {
        return '';
    }

    private function moderationColumn(string $column): string
    {
        return $this->moderationPrefix().$column;
    }
}
