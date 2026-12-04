<?php

namespace App\Actions\Gamification;

use App\Books\JourneyGeometry;
use App\Enums\Badge;
use App\Enums\JournalEntryType;
use App\Enums\ZoneKind;
use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Si alguien cumple ya una insignia (#269), mirando lo que hay: el diario, los km
 * (TraceJourney/JourneyGeometry), las reseñas y su zona. No guarda nada. Una
 * captura de un libro que registraste tú no cuenta (como en los puntos, #267).
 */
class BadgeCriteria
{
    /** @var array<int, list<float>> km de los libros de cada persona, ya calculados en este trabajo */
    private array $km = [];

    public function __construct(private JourneyGeometry $geometry) {}

    /** Olvida lo calculado: los km pueden haber cambiado desde la última comprobación */
    public function fresh(): self
    {
        $this->km = [];

        return $this;
    }

    public function meets(User $user, Badge $badge): bool
    {
        $threshold = $badge->threshold();

        return match ($badge) {
            Badge::FirstFlight => $this->entries($user, JournalEntryType::Released)->exists(),
            Badge::FirstCatch, Badge::Hunter => $this->catches($user) >= ($badge === Badge::FirstCatch ? 1 : $threshold),
            Badge::Globetrotter => max([0, ...$this->kmOfBooks($user)]) > $threshold,
            Badge::Marathon => array_sum($this->kmOfBooks($user)) > $threshold,
            Badge::Critic => Review::query()->where('user_id', $user->id)->whereNull('hidden_at')->count() >= $threshold,
            Badge::Relay => $this->relayed($user),
            Badge::Rescuer => $this->catchesOfOthers($user)->whereExists(fn (QueryBuilder $q) => $this->lostJustBefore($q))->exists(),
            Badge::Godparent => $this->mostReaders($user) >= $threshold,
            Badge::Neighbour => $this->releasesInZone($user) >= $threshold,
            Badge::Chronicler => JournalEntry::query()->where('user_id', $user->id)->whereNotNull('body')->whereNull('hidden_at')->count() >= $threshold,
        };
    }

    /** @return Builder<JournalEntry> */
    private function entries(User $user, JournalEntryType $type): Builder
    {
        return JournalEntry::query()->where('user_id', $user->id)->where('type', $type);
    }

    /**
     * Sus capturas de libros que no registró
     *
     * @return Builder<JournalEntry>
     */
    private function catchesOfOthers(User $user): Builder
    {
        return $this->entries($user, JournalEntryType::Caught)
            ->whereHas('book', fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('registered_by')->orWhere('registered_by', '!=', $user->id)));
    }

    /** Libros distintos de otros que ha capturado */
    private function catches(User $user): int
    {
        return $this->catchesOfOthers($user)->distinct()->count('book_id');
    }

    /**
     * Los km de cada libro que registró, una vez por persona en el mismo trabajo (Trotamundos y Maratón)
     *
     * @return list<float>
     */
    private function kmOfBooks(User $user): array
    {
        return $this->km[$user->id] ??= $this->geometry->kmOfBooksRegisteredBy($user->id);
    }

    /** Los lectores del libro suyo que más tiene, en una sola consulta */
    private function mostReaders(User $user): int
    {
        return (int) DB::table('journal_entries as e')
            ->join('books as b', 'b.id', '=', 'e.book_id')
            ->where('b.registered_by', $user->id)
            ->where('e.type', JournalEntryType::Caught->value)
            ->whereNotNull('e.user_id')
            ->whereColumn('e.user_id', '!=', 'b.registered_by')
            ->whereNull('e.deleted_at')
            ->groupBy('e.book_id')
            ->selectRaw('COUNT(DISTINCT e.user_id) AS readers')
            ->orderByDesc('readers')
            ->value('readers');
    }

    /** Ha capturado un libro de otro y lo ha vuelto a liberar como mucho N días después */
    private function relayed(User $user): bool
    {
        return $this->entries($user, JournalEntryType::Released)
            ->whereExists(fn (QueryBuilder $q) => $q->from('journal_entries as c')
                ->join('books', 'books.id', '=', 'c.book_id')
                ->whereColumn('c.book_id', 'journal_entries.book_id')
                ->whereColumn('c.user_id', 'journal_entries.user_id')
                ->whereColumn('c.id', '<', 'journal_entries.id')
                ->where('c.type', JournalEntryType::Caught->value)
                ->whereNull('c.deleted_at')
                ->whereRaw('(books.registered_by IS NULL OR books.registered_by <> c.user_id)')
                ->whereRaw('journal_entries.created_at <= c.created_at + make_interval(days => ?)', [Badge::Relay->threshold()]))
            ->exists();
    }

    /** La entrada anterior del diario a esta captura era «Perdido» */
    private function lostJustBefore(QueryBuilder $query): void
    {
        $query->from('journal_entries as p')
            ->whereColumn('p.book_id', 'journal_entries.book_id')
            ->where('p.type', JournalEntryType::Lost->value)
            ->whereNull('p.deleted_at')
            ->whereRaw('p.id = (SELECT MAX(id) FROM journal_entries prev WHERE prev.book_id = journal_entries.book_id AND prev.id < journal_entries.id AND prev.deleted_at IS NULL)');
    }

    /** Libros distintos que ha liberado dentro de su zona habitual, si la tiene encendida */
    private function releasesInZone(User $user): int
    {
        return DB::table('journal_entries as e')
            // Su zona habitual encendida: apagada se conserva, pero no se usa (#99)
            ->join('user_zones as z', fn ($join) => $join->on('z.user_id', '=', 'e.user_id')->where('z.kind', ZoneKind::Home->value)->where('z.is_active', true))
            ->where('e.user_id', $user->id)
            ->where('e.type', JournalEntryType::Released->value)
            ->whereNull('e.deleted_at')
            ->whereRaw('ST_DWithin(e.location, z.location, z.radius_m)')
            ->distinct()
            ->count('e.book_id');
    }
}
