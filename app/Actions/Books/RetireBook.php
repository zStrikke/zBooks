<?php

namespace App\Actions\Books;

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Retirar un libro de zBooks (#224): quien lo registró, con el libro en su
 * estantería, lo saca de circulación. El diario termina con la marca «Retirado» y el
 * libro pasa a `archived`; sigue siendo su poseedor, así que puede volver a liberarlo
 * desde «Retirados». Una captura también lo devuelve a circulación (CaptureBook).
 */
class RetireBook
{
    /**
     * @throws AuthorizationException si ya no puede retirarlo
     */
    public function retire(User $user, Book $book): JournalEntry
    {
        return DB::transaction(function () use ($user, $book): JournalEntry {
            // Como al liberar: una captura a la vez no puede pisarlo
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);

            if (! $book->isRetirableBy($user)) {
                throw new AuthorizationException;
            }

            $entry = $book->journalEntries()->create(['user_id' => $user->id, 'type' => JournalEntryType::Archived]);
            $book->forceFill(['status' => BookStatus::Archived])->save();

            return $entry;
        });
    }
}
