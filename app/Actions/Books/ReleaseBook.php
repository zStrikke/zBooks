<?php

namespace App\Actions\Books;

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Events\BookReleased;
use App\Images\PhotoUpload;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Liberar un libro (#129): su poseedor lo deja en un sitio público. Deja la
 * entrada «liberado» en el diario con el punto exacto, el nombre del sitio y una
 * pista (ADR-0018), y el libro se queda sin poseedor hasta que alguien lo capture.
 * Con una foto opcional del sitio (#217), que sale en «Dónde está».
 */
class ReleaseBook
{
    public const PLACE_MAX = 120;

    public const HINT_MAX = 280;

    /**
     * @param  array{latitude: numeric, longitude: numeric, place_name: string, hint?: string|null, photo?: UploadedFile|null}  $data  validado (ReleaseBookRequest)
     *
     * @throws AuthorizationException si ya no es su poseedor
     * @throws ValidationException si la foto no se puede leer
     */
    public function release(User $user, Book $book, array $data): JournalEntry
    {
        // La foto, antes y fuera de la transacción; si no se libera, se borra
        $photo = PhotoUpload::store($data['photo'] ?? null, 'journal');

        try {
            return $this->record($user, $book, $data, $photo);
        } catch (Throwable $e) {
            PhotoUpload::discard($photo);
            throw $e;
        }
    }

    /**
     * Bloquea la fila (dos liberaciones a la vez no pueden pisarse) y comprueba que lo tiene
     *
     * @throws AuthorizationException
     */
    private static function lockHeldBy(User $user, Book $book): Book
    {
        // Why this way: la BookPolicy ya comprobó en el controlador que es su poseedor, pero
        // eso fue antes de la transacción: entre medias alguien pudo capturarlo. La Policy
        // decide quién puede intentarlo (y qué botones ve); la Action lo confirma bajo bloqueo.
        $book = Book::query()->lockForUpdate()->findOrFail($book->id);
        if ($book->current_holder_id !== $user->id) {
            throw new AuthorizationException;
        }

        return $book;
    }

    /**
     * @param  array{latitude: numeric, longitude: numeric, place_name: string, hint?: string|null}  $data
     */
    private function record(User $user, Book $book, array $data, ?string $photo): JournalEntry
    {
        return DB::transaction(function () use ($user, $book, $data, $photo): JournalEntry {
            $book = self::lockHeldBy($user, $book);
            $hint = trim((string) ($data['hint'] ?? ''));

            $entry = $book->journalEntries()->create([
                'user_id' => $user->id,
                'type' => JournalEntryType::Released,
                'body' => $hint === '' ? null : $hint,
                'photo' => $photo,
                'place_name' => trim($data['place_name']),
                'location' => Point::makeGeodetic((float) $data['latitude'], (float) $data['longitude']),
                'location_kind' => LocationKind::Point,
            ]);

            $book->forceFill(['status' => BookStatus::Released, 'current_holder_id' => null])->save();
            BookReleased::dispatch($entry);

            return $entry;
        });
    }
}
