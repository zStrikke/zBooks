<?php

namespace App\Users;

use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;

/**
 * Cifras del perfil (#16). Solo números, nunca qué libros (ADR-0010).
 *
 * Registrados desde la #109, liberados desde la #129 y capturados desde la #130.
 */
readonly class ProfileStats
{
    public function __construct(
        public int $registered,
        public int $released,
        public int $caught,
    ) {}

    public static function for(User $user): self
    {
        $registered = Book::withTrashed()->where('registered_by', $user->id)->count();

        return new self(
            registered: $registered,
            released: self::entries($user, JournalEntryType::Released),
            caught: self::entries($user, JournalEntryType::Caught),
        );
    }

    private static function entries(User $user, JournalEntryType $type): int
    {
        return JournalEntry::query()->where('user_id', $user->id)->where('type', $type)->count();
    }
}
