<?php

namespace App\Actions\Books;

use App\Books\CatchRecipients;
use App\Books\ClaimLinks;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Events\BookCaught as Caught;
use App\Events\BookReleased;
use App\Images\PhotoUpload;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Notifications\BookCaught;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Capturar un libro (#130, diagrama 03): se puede en cualquier estado menos si
 * ya lo tengo yo, porque el libro físico se mueve aunque nadie lo marque.
 *
 * Deja la entrada «capturado», con la ciudad o el punto si se cuentan. Si quien
 * captura ya lo ha dejado en otro sitio, deja también «liberado» con su punto.
 * Nunca inventa entradas: si lo tenía otro usuario, para él queda de viaje.
 *
 * Avisa por email a quien lo registró, lo liberó o lo tenía (#133).
 *
 * Sin cuenta (#131), la entrada es de «un invitado» y, si se lo queda, el libro
 * pasa a `caught`, sin poseedor; si deja su email, le llega el enlace para
 * reclamarla (#132), que se usa y no se guarda. El antispam de los invitados va
 * antes, en la web (App\Http\Antispam\GuestCaptureGuard), que reserva un intento del
 * máximo por libro y lo devuelve si esto falla (#205): la API tendrá el suyo (#239).
 *
 * Un miembro verificado puede añadir una foto (#217): va con la entrada que dice dónde
 * está ahora el libro, la captura si se lo queda y la liberación si ya lo ha dejado.
 */
class CaptureBook
{
    public const COMMENT_MAX = 280;

    public const FOUND = ['none', 'city', 'point'];

    public const OUTCOMES = ['keep', 'left'];

    /**
     * @param  array{comment?: string|null, found: string, found_latitude?: numeric, found_longitude?: numeric, found_place?: string, outcome: string, left_latitude?: numeric, left_longitude?: numeric, left_place?: string, email?: string|null, photo?: UploadedFile|null}  $data  validado (CaptureBookRequest)
     *
     * @throws ValidationException si ya es su poseedor o la foto no se puede leer
     */
    public function capture(?User $user, Book $book, array $data): JournalEntry
    {
        // Solo miembros verificados; antes y fuera de la transacción, y se borra si no se captura.
        // Why this way: el disco no entra en el rollback de la base de datos. Guardarla
        // dentro dejaría igualmente un fichero huérfano si algo falla y alargaría el bloqueo
        // del libro lo que tarde en procesarse la imagen; así, el catch la borra a mano.
        $photo = $user?->hasVerifiedEmail() ? PhotoUpload::store($data['photo'] ?? null, 'journal') : null;

        try {
            return $this->record($user, $book, $data, $photo);
        } catch (Throwable $e) {
            PhotoUpload::discard($photo);
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function record(?User $user, Book $book, array $data, ?string $photo): JournalEntry
    {
        $left = $data['outcome'] === 'left';

        return DB::transaction(function () use ($user, $book, $data, $photo, $left): JournalEntry {
            // Como al liberar: una captura y una liberación a la vez no se pisan.
            // Good for learning: lockForUpdate() es un SELECT … FOR UPDATE. Se vuelve a leer el
            // libro dentro de la transacción en lugar de usar el $book que llega, que se cargó
            // antes y puede estar viejo: las comprobaciones de después miran la fila bloqueada.
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);

            self::ensureNotHolder($user, $book);

            $previousHolder = $book->current_holder_id;
            $caught = $this->caught($user, $book, $data, $left ? null : $photo);

            $released = $left
                ? $this->leave($user, $book, $data, $photo)
                : $this->keep($user, $book);

            self::announce($user, $book, $caught, $released, $previousHolder, $data);

            return $caught;
        });
    }

    /**
     * La entrada «capturado», con el comentario y dónde lo encontró si lo cuenta
     *
     * @param  array<string, mixed>  $data
     */
    private function caught(?User $user, Book $book, array $data, ?string $photo): JournalEntry
    {
        return $book->journalEntries()->create([
            'user_id' => $user?->id,
            'by_guest' => $user === null,
            'type' => JournalEntryType::Caught,
            'body' => self::text($data['comment'] ?? null),
            'photo' => $photo,
            ...self::foundPlace($data),
        ]);
    }

    /**
     * «Ya lo he dejado en otro sitio»: la liberación, con su punto exacto.
     *
     * @param  array<string, mixed>  $data
     */
    private function leave(?User $user, Book $book, array $data, ?string $photo): JournalEntry
    {
        $released = $book->journalEntries()->create([
            'user_id' => $user?->id,
            'by_guest' => $user === null,
            'type' => JournalEntryType::Released,
            'photo' => $photo,
            'place_name' => trim((string) $data['left_place']),
            'location' => Point::makeGeodetic((float) $data['left_latitude'], (float) $data['left_longitude']),
            'location_kind' => LocationKind::Point,
        ]);

        $book->forceFill(['status' => BookStatus::Released, 'current_holder_id' => null])->save();

        return $released;
    }

    /** «Me lo quedo»: no hay liberación */
    private function keep(?User $user, Book $book): null
    {
        $book->forceFill(self::keptBy($user))->save();

        return null;
    }

    /**
     * Dónde lo encontró, si lo cuenta: la ciudad (su centro aproximado) o un punto.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function foundPlace(array $data): array
    {
        if ($data['found'] === 'none') {
            return [];
        }

        return [
            'place_name' => trim((string) $data['found_place']),
            'location' => Point::makeGeodetic((float) $data['found_latitude'], (float) $data['found_longitude']),
            'location_kind' => $data['found'] === 'city' ? LocationKind::City : LocationKind::Point,
        ];
    }

    private static function text(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }

    /**
     * «Me lo quedo»: a su estantería; si es un invitado, «en manos de un lector».
     *
     * @return array<string, mixed>
     */
    private static function keptBy(?User $user): array
    {
        // Why this way: un invitado no tiene usuario, así que el libro no puede ir a «su
        // estantería». Queda `caught` y sin poseedor; si reclama la captura (ClaimCapture),
        // pasa a ser suyo. Así ningún libro tiene un poseedor que no existe.
        return $user === null
            ? ['status' => BookStatus::Caught, 'current_holder_id' => null]
            : ['status' => BookStatus::OnShelf, 'current_holder_id' => $user->id];
    }

    /**
     * Los avisos de la captura: a quien lo registró, lo liberó o lo tenía (#133) y,
     * a un invitado que se lo queda, el enlace para reclamarla (#132); y sus eventos
     * de dominio (#266). Todo sale solo si la transacción termina bien (afterCommit).
     *
     * @param  array<string, mixed>  $data
     */
    private static function announce(?User $user, Book $book, JournalEntry $caught, ?JournalEntry $released, ?int $previousHolder, array $data): void
    {
        Notification::send(CatchRecipients::for($book, $caught, $previousHolder), new BookCaught($caught, $released));
        self::sendClaimLink($user, $caught, $data);
        self::dispatchEvents($caught, $released);
    }

    /**
     * El enlace para reclamarla (#132): solo a un invitado que se lo queda y deja
     * su email. El aviso sale tras la transacción (afterCommit).
     *
     * @param  array<string, mixed>  $data
     */
    private static function sendClaimLink(?User $user, JournalEntry $caught, array $data): void
    {
        $email = trim((string) ($data['email'] ?? ''));
        if ($user === null && $data['outcome'] === 'keep' && $email !== '') {
            ClaimLinks::send($caught, $email);
        }
    }

    /** Eventos de dominio (ADR-0023): la captura y, si ya lo ha dejado, la liberación */
    private static function dispatchEvents(JournalEntry $caught, ?JournalEntry $released): void
    {
        Caught::dispatch($caught);
        if ($released !== null) {
            BookReleased::dispatch($released);
        }
    }

    /** Nadie captura un libro que ya tiene */
    private static function ensureNotHolder(?User $user, Book $book): void
    {
        if ($user !== null && $book->current_holder_id === $user->id) {
            throw ValidationException::withMessages(['book' => __('You already have this book on your shelf.')]);
        }
    }
}
