<?php

namespace App\Actions\Books;

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reclamar una captura hecha sin cuenta (#132, diagrama 03: CAUGHT → ON_SHELF).
 * La entrada pasa a ser del miembro (y la liberación que hizo en el mismo
 * momento, si dijo dónde lo dejó). El libro pasa a su estantería solo si nadie
 * lo ha movido desde entonces; si no, la captura es suya, pero el libro sigue
 * su viaje. El enlace no vuelve a servir.
 */
class ClaimCapture
{
    /** @return bool si el libro ha pasado a su estantería */
    public function claim(User $user, JournalEntry $caught): bool
    {
        return DB::transaction(function () use ($user, $caught): bool {
            $book = Book::query()->lockForUpdate()->findOrFail($caught->book_id);
            $siguientes = $book->journalEntries()->where('id', '>', $caught->id)->oldest('id')->get();

            // La liberación del mismo envío: «ya lo he dejado en otro sitio» (#130)
            $suya = self::sameSubmission($caught, $siguientes->first());
            $despues = $siguientes->reject(fn (JournalEntry $e): bool => $e->is($suya));

            foreach (array_filter([$caught, $suya]) as $entrada) {
                $entrada->forceFill(self::claimedBy($user))->save();
            }

            $sigueAhi = $despues->isEmpty() && $book->status === BookStatus::Caught;
            if ($sigueAhi) {
                $book->update(['status' => BookStatus::OnShelf, 'current_holder_id' => $user->id]);
            }

            return $sigueAhi;
        });
    }

    /** La liberación del mismo envío («ya lo he dejado en otro sitio», #130): justo después y como invitado */
    private static function sameSubmission(JournalEntry $caught, ?JournalEntry $next): ?JournalEntry
    {
        $mismoEnvio = $next !== null
            && $next->by_guest
            && $next->type === JournalEntryType::Released
            && abs(($next->created_at?->getTimestamp() ?? 0) - ($caught->created_at?->getTimestamp() ?? 0)) <= 5;

        return $mismoEnvio ? $next : null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function claimedBy(User $user): array
    {
        return ['user_id' => $user->id, 'by_guest' => false, 'claim_token_hash' => null, 'claim_expires_at' => null];
    }
}
