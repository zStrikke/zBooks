<?php

namespace App\Events;

use App\Models\JournalEntry;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Alguien ha capturado un libro (#130, #131). Si fue un invitado (`by_guest`),
 * no cuenta para nadie hasta que la reclame (CaptureClaimed).
 *
 * Evento de dominio (ADR-0023): se lanza tras el commit y los efectos
 * (puntos, insignias, avisos) van en listeners en cola.
 *
 * Good for learning: con ShouldDispatchAfterCommit, si se lanza dentro de una
 * transacción, Laravel lo retiene hasta el commit, y si hay rollback no sale. Sin
 * esto, un listener en cola podría ejecutarse antes del commit y no encontrar la
 * captura, o puntuar algo que luego se deshizo. Lo exige un test de tests/Arch.
 */
final class BookCaught implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly JournalEntry $entry) {}
}
