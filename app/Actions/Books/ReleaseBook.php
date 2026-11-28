<?php

namespace App\Actions\Books;

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Rules\NoLinks;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Liberar un libro (#129): su poseedor lo deja en un sitio público. Deja la
 * entrada «liberado» en el diario con el punto exacto, el nombre del sitio y una
 * pista (ADR-0018), y el libro se queda sin poseedor hasta que alguien lo capture.
 */
class ReleaseBook
{
    public const PLACE_MAX = 120;

    public const HINT_MAX = 280;

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws AuthorizationException si ya no es su poseedor
     */
    public function release(User $user, Book $book, array $input): JournalEntry
    {
        /** @var array{latitude: numeric, longitude: numeric, place_name: string, hint?: string|null} $data */
        $data = Validator::make($input, self::rules())->validate();

        return DB::transaction(function () use ($user, $book, $data): JournalEntry {
            // Bloquea la fila: dos liberaciones a la vez no pueden pisarse
            $book = Book::query()->lockForUpdate()->findOrFail($book->id);

            if ($book->current_holder_id !== $user->id) {
                throw new AuthorizationException;
            }

            $hint = trim((string) ($data['hint'] ?? ''));

            $entry = $book->journalEntries()->create([
                'user_id' => $user->id,
                'type' => JournalEntryType::Released,
                'body' => $hint === '' ? null : $hint,
                'place_name' => trim($data['place_name']),
                'location' => Point::makeGeodetic((float) $data['latitude'], (float) $data['longitude']),
                'location_kind' => LocationKind::Point,
            ]);

            $book->update(['status' => BookStatus::Released, 'current_holder_id' => null]);

            return $entry;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'place_name' => ['required', 'string', 'max:'.self::PLACE_MAX, new NoLinks],
            'hint' => ['nullable', 'string', 'max:'.self::HINT_MAX, new NoLinks],
        ];
    }
}
