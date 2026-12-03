<?php

namespace App\Events;

use App\Models\JournalEntry;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Un libro se ha liberado (#129), también al capturarlo y dejarlo en otro sitio.
 * Su entrada del diario dice quién (`user_id`, null si fue un invitado) y dónde.
 *
 * Evento de dominio (ADR-0023): se lanza tras el commit y los efectos
 * (puntos, insignias, avisos) van en listeners en cola.
 */
final class BookReleased implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly JournalEntry $entry) {}
}
