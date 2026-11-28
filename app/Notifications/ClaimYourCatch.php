<?php

namespace App\Notifications;

use App\Books\ClaimLinks;
use App\Models\JournalEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * El enlace para quedarse una captura hecha sin cuenta (#132). Se envía en el
 * momento a un email que no se guarda.
 */
class ClaimYourCatch extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly JournalEntry $caught,
        public readonly string $token,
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

    public function toMail(): MailMessage
    {
        $titulo = $this->caught->book->work->title;

        return (new MailMessage)
            ->subject(__('Your catch of «:title» on zBooks', ['title' => $titulo]))
            ->greeting(__('Thank you for telling it!'))
            ->line(__('If you create an account (or log in), this catch will be yours, and the book too if nobody has caught it since.'))
            ->action(__('Make the catch mine'), route('claims.show', $this->token))
            ->line(__('The link works once and expires in :days days.', ['days' => ClaimLinks::DAYS]))
            ->line(__('We have not kept your email: if you lose this message, the catch will stay as «a guest».'));
    }
}
