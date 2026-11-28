<?php

namespace App\Books;

use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * A quién avisar cuando capturan un libro (#133): quien lo registró, quien lo
 * liberó por última vez y quien lo tenía en su estantería. Nunca a quien lo
 * captura, nunca dos veces a la misma persona y solo si no ha apagado los avisos.
 */
class CatchRecipients
{
    /**
     * @return Collection<int, User>
     */
    public static function for(Book $book, JournalEntry $caught, ?int $previousHolderId): Collection
    {
        $ultimaLiberacion = $book->journalEntries()
            ->where('type', JournalEntryType::Released)
            ->where('id', '<', $caught->id)
            ->latest('id')
            ->value('user_id');

        $ids = collect([$book->registered_by, $ultimaLiberacion, $previousHolderId])
            ->filter()
            ->unique()
            ->reject(fn (int $id): bool => $id === $caught->user_id);

        return User::query()->whereIn('id', $ids)->where('notify_catches', true)->get();
    }
}
