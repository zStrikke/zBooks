<?php

namespace App\Actions\Books;

use App\Books\Impact;
use App\Books\JourneyGeometry;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Lo que han provocado los libros que alguien registró (#270), con lo que ya hay:
 * el diario (lectores), el viaje (km, las paradas de solo la ciudad hasta su centro)
 * y el estado de cada libro (en circulación). Sin guardar nada nuevo.
 */
class MeasureImpact
{
    public function __construct(private JourneyGeometry $geometry) {}

    public function forUser(User $user): Impact
    {
        return new Impact(
            readers: $this->readers($user),
            km: array_sum($this->geometry->kmOfBooksRegisteredBy($user->id)),
            inCirculation: $this->inCirculation($user),
            approximate: $this->approximate($user),
        );
    }

    /** Alguna parada de sus libros es de solo la ciudad */
    private function approximate(User $user): bool
    {
        return $this->entriesOfBooks($user)
            ->whereIn('e.type', array_map(fn (JournalEntryType $t) => $t->value, JourneyGeometry::STOP_TYPES))
            ->where('e.location_kind', LocationKind::City->value)
            ->exists();
    }

    /** Las entradas del diario de los libros que registró (sin los borrados) */
    private function entriesOfBooks(User $user): QueryBuilder
    {
        return DB::table('journal_entries as e')
            ->join('books as b', 'b.id', '=', 'e.book_id')
            ->where('b.registered_by', $user->id)
            ->whereNull('b.deleted_at')
            ->whereNull('e.deleted_at');
    }

    /**
     * Personas distintas con cuenta que han capturado alguno de sus libros: sin contarle
     * a él, y un invitado solo si reclamó la captura (entonces ya tiene user_id)
     */
    private function readers(User $user): int
    {
        return $this->entriesOfBooks($user)
            ->where('e.type', JournalEntryType::Caught->value)
            ->whereNotNull('e.user_id')
            ->where('e.user_id', '!=', $user->id)
            ->distinct()
            ->count('e.user_id');
    }

    /** Sus libros que no están en su estantería, ni perdidos ni retirados */
    private function inCirculation(User $user): int
    {
        return Book::query()
            ->where('registered_by', $user->id)
            ->whereNotIn('status', [BookStatus::Lost, BookStatus::Archived])
            ->whereNot(fn (Builder $q) => $q->where('status', BookStatus::OnShelf)->where('current_holder_id', $user->id))
            ->count();
    }
}
