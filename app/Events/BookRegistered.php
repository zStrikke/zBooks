<?php

namespace App\Events;

use App\Models\Book;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Alguien ha registrado un libro (#108): quien lo hizo es `registered_by`.
 *
 * Evento de dominio (ADR-0023): se lanza tras el commit y los efectos
 * (puntos, insignias, avisos) van en listeners en cola.
 */
final class BookRegistered implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Book $book) {}
}
