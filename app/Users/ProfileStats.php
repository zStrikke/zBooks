<?php

namespace App\Users;

use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;

/**
 * Cifras del perfil (#16). Solo números, nunca qué libros (ADR-0010).
 *
 * Registrados cuenta desde la #109 y liberados desde la #129; capturados llega
 * con la #130: hasta entonces es 0, que es su valor real.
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

        $released = JournalEntry::query()
            ->where('user_id', $user->id)
            ->where('type', JournalEntryType::Released)
            ->count();

        return new self(registered: $registered, released: $released, caught: 0);
    }
}
