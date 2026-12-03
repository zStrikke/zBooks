<?php

namespace App\Events;

use App\Models\JournalEntry;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Un invitado ha reclamado su captura al crear su cuenta (#132): desde ahora
 * la entrada es suya (`user_id`).
 *
 * Evento de dominio (ADR-0023): se lanza tras el commit y los efectos
 * (puntos, insignias, avisos) van en listeners en cola.
 */
final class CaptureClaimed implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly JournalEntry $entry) {}
}
