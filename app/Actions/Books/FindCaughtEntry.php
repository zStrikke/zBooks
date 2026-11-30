<?php

namespace App\Actions\Books;

use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;

/**
 * La captura que se acaba de hacer, para su confirmación (#130, #131): solo si es de
 * quien la pide (un miembro, la suya; un invitado, una de invitado). Si no, null y
 * la confirmación no se enseña.
 */
class FindCaughtEntry
{
    public function find(Book $book, ?User $user, mixed $entryId): ?JournalEntry
    {
        if ($entryId === null) {
            return null;
        }

        return $book->journalEntries()
            ->where('id', $entryId)
            ->where('type', JournalEntryType::Caught)
            ->when(
                $user,
                fn ($q) => $q->where('user_id', $user?->id),
                fn ($q) => $q->where('by_guest', true),
            )
            ->first();
    }
}
