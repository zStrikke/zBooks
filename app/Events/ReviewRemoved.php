<?php

namespace App\Events;

use App\Models\Review;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Una reseña deja de verse (#221, #223): la ha borrado su autor o la han ocultado,
 * un moderador o los reportes. Ocultarla solo lo lanza la primera vez, pero puede
 * repetirse: una oculta que luego se borra, o una restaurada que se vuelve a ocultar.
 * Restaurarla no lanza nada (se decide en la #267); los listeners, idempotentes.
 *
 * Evento de dominio (ADR-0023): se lanza tras el commit y los efectos
 * (puntos, insignias, avisos) van en listeners en cola.
 */
final class ReviewRemoved implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public readonly Review $review) {}
}
