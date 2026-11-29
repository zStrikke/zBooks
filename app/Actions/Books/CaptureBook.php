<?php

namespace App\Actions\Books;

use App\Books\CatchRecipients;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Notifications\BookCaught;
use App\Rules\NoLinks;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
 * pasa a `caught`, sin poseedor. El antispam de los invitados va antes, en la web
 * (App\Books\GuestCaptureGuard).
 */
class CaptureBook
{
    public const COMMENT_MAX = 280;

    public const FOUND = ['none', 'city', 'point'];

    public const OUTCOMES = ['keep', 'left'];

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException si ya es su poseedor
     */
    public function capture(?User $user, Book $book, array $input): JournalEntry
    {
        /** @var array{comment?: string|null, found: string, found_latitude?: numeric, found_longitude?: numeric, found_place?: string, outcome: string, left_latitude?: numeric, left_longitude?: numeric, left_place?: string} $data */
        $data = Validator::make($input, self::rules())->validate();

        return DB::transaction(function () use ($user, $book, $data): JournalEntry {
            // Como al liberar: una captura y una liberación a la vez no se pisan
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);

            self::ensureNotHolder($user, $book);

            $previousHolder = $book->current_holder_id;
            $caught = $book->journalEntries()->create([
                'user_id' => $user?->id,
                'by_guest' => $user === null,
                'type' => JournalEntryType::Caught,
                'body' => self::text($data['comment'] ?? null),
                ...self::foundPlace($data),
            ]);

            $released = $data['outcome'] === 'left'
                ? $this->leave($user, $book, $data)
                : $this->keep($user, $book);

            // En cola y solo si la transacción termina bien (#133)
            $recipients = CatchRecipients::for($book, $caught, $previousHolder);
            Notification::send($recipients, new BookCaught($caught, $released));

            return $caught;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $place = ['string', 'max:'.ReleaseBook::PLACE_MAX, new NoLinks];

        return [
            'comment' => ['nullable', 'string', 'max:'.self::COMMENT_MAX, new NoLinks],
            'found' => ['required', Rule::in(self::FOUND)],
            'found_latitude' => ['exclude_if:found,none', 'required', 'numeric', 'between:-90,90'],
            'found_longitude' => ['exclude_if:found,none', 'required', 'numeric', 'between:-180,180'],
            'found_place' => ['exclude_if:found,none', 'required', ...$place],
            'outcome' => ['required', Rule::in(self::OUTCOMES)],
            'left_latitude' => ['exclude_unless:outcome,left', 'required', 'numeric', 'between:-90,90'],
            'left_longitude' => ['exclude_unless:outcome,left', 'required', 'numeric', 'between:-180,180'],
            'left_place' => ['exclude_unless:outcome,left', 'required', ...$place],
        ];
    }

    /**
     * «Ya lo he dejado en otro sitio»: la liberación, con su punto exacto.
     *
     * @param  array<string, mixed>  $data
     */
    private function leave(?User $user, Book $book, array $data): JournalEntry
    {
        $released = $book->journalEntries()->create([
            'user_id' => $user?->id,
            'by_guest' => $user === null,
            'type' => JournalEntryType::Released,
            'place_name' => trim((string) $data['left_place']),
            'location' => Point::makeGeodetic((float) $data['left_latitude'], (float) $data['left_longitude']),
            'location_kind' => LocationKind::Point,
        ]);

        $book->update(['status' => BookStatus::Released, 'current_holder_id' => null]);

        return $released;
    }

    /** «Me lo quedo»: no hay liberación */
    private function keep(?User $user, Book $book): null
    {
        $book->update(self::keptBy($user));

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
        return $user === null
            ? ['status' => BookStatus::Caught, 'current_holder_id' => null]
            : ['status' => BookStatus::OnShelf, 'current_holder_id' => $user->id];
    }

    /** Nadie captura un libro que ya tiene */
    private static function ensureNotHolder(?User $user, Book $book): void
    {
        if ($user !== null && $book->current_holder_id === $user->id) {
            throw ValidationException::withMessages(['book' => __('You already have this book on your shelf.')]);
        }
    }
}
