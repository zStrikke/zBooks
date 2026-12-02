<?php

namespace App\Notifications;

use App\Models\Contracts\Reportable;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Se ha ocultado algo tuyo (#223, ADR-0021), por acumulación de reportes o a mano por un
 * moderador: una reseña, un comentario del diario o la nota de un libro. Nunca dice quién
 * lo reportó. Enlaza a la ficha pública (ADR-0022). En cola, y solo cuando el ocultado
 * ya está guardado.
 */
class ContentHidden extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Model&Reportable $content,
        public readonly bool $byModerator = false,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $book = $this->content->reportedBook();
        $title = addcslashes($book->work->title, '\\`*_{}[]()#+-!|<>~');

        return (new MailMessage)
            ->subject(__('We have hidden something of yours on zBooks'))
            ->greeting(__('Hello, :username!', ['username' => $notifiable->username]))
            ->line($this->what($title).' '.($this->byModerator
                ? __('A moderator has reviewed it and decided to hide it.')
                : __('Several members reported it, and it will stay hidden until a moderator reviews it.')))
            ->action(__('See the book'), route('books.public.show', $book->public_id))
            ->line(__('We will never tell you who reported it.'));
    }

    private function what(string $title): string
    {
        return match ($this->content->reportRouteType()) {
            'review' => __('We have hidden your review of «:title».', ['title' => $title]),
            // Una entrada del diario con solo foto (#217): no hay comentario del que hablar
            'entry' => $this->content->reportedText() === null
                ? __('We have hidden your photo in the journal of «:title».', ['title' => $title])
                : __('We have hidden your comment in the journal of «:title».', ['title' => $title]),
            default => __('We have hidden the note of «:title».', ['title' => $title]),
        };
    }
}
