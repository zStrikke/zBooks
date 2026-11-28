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
        public readonly ?string $sealedEmail = null,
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
            ->line(__('If you create an account (or log in) while you still have the book, this catch and the book will be yours.'))
            ->action(__('Make the catch mine'), route('claims.show', array_filter(['token' => $this->token, 'e' => $this->sealedEmail])))
            ->line(__('The link works once and expires in :days days.', ['days' => ClaimLinks::DAYS]))
            ->line(__('We have not kept your email: if you lose this message, the catch will stay as «a guest».'));
    }
}
