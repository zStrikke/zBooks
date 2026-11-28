<?php

namespace App\Policies;

use App\Models\JournalEntry;
use App\Models\User;

/**
 * Quién ve al autor de una entrada del diario (#33, ADR-0010). Por defecto
 * nadie: «un usuario». Solo el propio autor se ve a sí mismo («Tú»); con la
 * #37 lo verán también sus amigos, y el panel de administración en la v0.6.0.
 */
class JournalEntryPolicy
{
    public function viewAuthor(?User $viewer, JournalEntry $entry): bool
    {
        return $viewer !== null && $entry->user_id !== null && $entry->user_id === $viewer->id;
    }
}
