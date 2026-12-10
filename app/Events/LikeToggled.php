<?php

namespace App\Events;

use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Alguien ha marcado (o quitado) «Me ha servido» o 👍 (#271). Sin puntos: de momento
 * nadie lo escucha; lo usará el aviso en directo con Reverb (v0.9.0).
 *
 * Evento de dominio (ADR-0023): se lanza tras el commit.
 */
final class LikeToggled implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly Review|JournalEntry $content,
        public readonly bool $liked,
    ) {}
}
