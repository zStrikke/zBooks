<?php

namespace App\Actions\Books;

use App\Enums\BookStatus;
use App\Events\CaptureClaimed;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reclamar una captura hecha sin cuenta (#132, diagrama 03: CAUGHT → ON_SHELF).
 *
 * Decisión del PO: el invitado puede hacerse cuenta mientras el libro siga en
 * sus manos. Si ya lo ha movido alguien (o él mismo lo dejó), la oportunidad
 * se pierde y la captura se queda como «un invitado». Reclamarla siempre trae
 * el libro a su estantería. El enlace no vuelve a servir.
 */
class ClaimCapture
{
    /** ¿Sigue el libro en manos de quien hizo esta captura? */
    public static function stillHeld(JournalEntry $caught): bool
    {
        $book = $caught->book;

        return $book->status === BookStatus::Caught
            && ! $book->journalEntries()->where('id', '>', $caught->id)->exists();
    }

    /** @return bool false si el libro ya había seguido su viaje: no se reclama nada */
    public function claim(User $user, JournalEntry $caught): bool
    {
        return DB::transaction(function () use ($user, $caught): bool {
            Book::query()->lockForUpdate()->findOrFail($caught->book_id);

            if (! self::stillHeld($caught->fresh() ?? $caught)) {
                return false;
            }

            $caught->forceFill([
                'user_id' => $user->id,
                'by_guest' => false,
                'claim_token_hash' => null,
                'claim_expires_at' => null,
            ])->save();
            $caught->book->forceFill(['status' => BookStatus::OnShelf, 'current_holder_id' => $user->id])->save();
            CaptureClaimed::dispatch($caught);

            return true;
        });
    }
}
