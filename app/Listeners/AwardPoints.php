<?php

namespace App\Listeners;

use App\Actions\Gamification\RecordPoints;
use App\Enums\PointAction;
use App\Events\BookCaught;
use App\Events\BookRegistered;
use App\Events\BookReleased;
use App\Events\CaptureClaimed;
use App\Events\ReviewPublished;
use App\Events\ReviewRemoved;
use App\Events\ReviewRestored;
use App\Models\JournalEntry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

/**
 * Los puntos de cada evento de dominio (#267, ADR-0023), en la cola. Lo que vale
 * cada acción está en config; «una vez por ejemplar» va en la clave de idempotencia.
 * Un invitado no da puntos a nadie hasta que reclama su captura.
 */
class AwardPoints implements ShouldQueue
{
    /**
     * Si el ejemplar o la reseña ya no existen, no hay nada que puntuar
     *
     * Good for learning: el evento viaja a la cola con SerializesModels, que guarda solo el
     * id de cada modelo y lo vuelve a cargar al ejecutarse. Si entre medias se borró, el job
     * fallaría con ModelNotFoundException; así se descarta sin más.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(private RecordPoints $points = new RecordPoints) {}

    // Good for learning: con el descubrimiento de eventos, Laravel registra cada método
    // handle…() para el evento de su parámetro: un listener puede escuchar varios eventos.
    public function handleBookRegistered(BookRegistered $event): void
    {
        $book = $event->book;
        // Sin quien lo registró (borró su cuenta antes de que llegara la cola), no hay a quién dárselos
        if ($book->registered_by !== null) {
            $this->points->record($book->registered_by, PointAction::BookRegistered, $book, "book_registered:{$book->id}");
        }
    }

    public function handleBookReleased(BookReleased $event): void
    {
        $entry = $event->entry;
        if ($entry->user_id !== null) {
            $this->points->record($entry->user_id, PointAction::BookReleased, $entry, "book_released:{$entry->book_id}:{$entry->user_id}");
        }
    }

    public function handleBookCaught(BookCaught $event): void
    {
        $this->caughtBy($event->entry);
    }

    public function handleCaptureClaimed(CaptureClaimed $event): void
    {
        $this->caughtBy($event->entry);
    }

    /** Publicar, quitar o restaurar: los tres cuadran la reseña con cómo está ahora */
    public function handleReviewPublished(ReviewPublished $event): void
    {
        $this->points->reconcileReview($event->review);
    }

    public function handleReviewRemoved(ReviewRemoved $event): void
    {
        $this->points->reconcileReview($event->review);
    }

    public function handleReviewRestored(ReviewRestored $event): void
    {
        $this->points->reconcileReview($event->review);
    }

    /**
     * +2 a quien lo captura y +5 a quien lo registró, una vez por ejemplar y lector, en
     * una sola transacción. Ni un invitado (hasta que la reclama) ni quien lo registró
     * cuentan como lector; si quien lo registró ya no tiene cuenta, solo los +2.
     */
    private function caughtBy(JournalEntry $entry): void
    {
        $catcher = $entry->user_id;
        $registrar = $entry->book->registered_by;
        if ($catcher === null || $catcher === $registrar) {
            return;
        }

        DB::transaction(function () use ($entry, $catcher, $registrar): void {
            $this->points->record($catcher, PointAction::BookCaught, $entry, "book_caught:{$entry->book_id}:{$catcher}");
            if ($registrar !== null) {
                $this->points->record($registrar, PointAction::OwnBookCaught, $entry, "own_book_caught:{$entry->book_id}:{$catcher}");
            }
        });
    }
}
