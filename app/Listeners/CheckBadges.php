<?php

namespace App\Listeners;

use App\Actions\Gamification\AwardBadges;
use App\Enums\Badge;
use App\Events\BookCaught;
use App\Events\BookReleased;
use App\Events\CaptureClaimed;
use App\Events\ReviewPublished;
use App\Events\ReviewRestored;
use App\Models\JournalEntry;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Qué insignias mirar con cada evento de dominio (#269, ADR-0023), en la cola:
 * las de quien lo hizo y, si el libro se ha movido, las de quien lo registró.
 * Un invitado no consigue nada hasta que reclama su captura.
 */
class CheckBadges implements ShouldQueue
{
    public bool $deleteWhenMissingModels = true;

    public function __construct(private AwardBadges $badges) {}

    public function handleBookReleased(BookReleased $event): void
    {
        $entry = $event->entry;
        $this->badges->check($entry->user_id, Badge::FirstFlight, Badge::Relay, Badge::Neighbour, Badge::Chronicler);
        $this->badges->check($entry->book->registered_by, Badge::Globetrotter, Badge::Marathon);
    }

    public function handleBookCaught(BookCaught $event): void
    {
        $this->caught($event->entry);
    }

    public function handleCaptureClaimed(CaptureClaimed $event): void
    {
        $this->caught($event->entry);
    }

    public function handleReviewPublished(ReviewPublished $event): void
    {
        $this->badges->check($event->review->user_id, Badge::Critic);
    }

    /** Una reseña restaurada vuelve a contar para Crítico */
    public function handleReviewRestored(ReviewRestored $event): void
    {
        $this->badges->check($event->review->user_id, Badge::Critic);
    }

    private function caught(JournalEntry $entry): void
    {
        $this->badges->check($entry->user_id, Badge::FirstCatch, Badge::Hunter, Badge::Rescuer, Badge::Chronicler);
        $this->badges->check($entry->book->registered_by, Badge::Godparent, Badge::Globetrotter, Badge::Marathon);
    }
}
