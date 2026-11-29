<?php

namespace App\Notifications;

use App\Enums\LocationKind;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Han capturado tu libro (#133): a quien lo registró, a quien lo liberó por
 * última vez y a quien lo tenía. Dice dónde lo encontraron y el comentario,
 * nunca quién (ADR-0010). En cola, y solo cuando la captura ya está guardada.
 */
class BookCaught extends Notification implements ShouldQueue
{
    use Queueable;

    /** Días que vale el enlace para dejar de recibir estos avisos */
    public const UNSUBSCRIBE_DAYS = 90;

    public function __construct(
        public readonly JournalEntry $caught,
        public readonly ?JournalEntry $released = null,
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
        $book = $this->caught->book;
        $title = $book->work->title;

        $mail = (new MailMessage)
            ->subject(__('Someone has found «:title»', ['title' => $title]))
            ->greeting(__('Hello, :username!', ['username' => $notifiable->username]))
            ->line($this->where($title, $book->code()->formatted()));

        if ($this->caught->body) {
            $mail->line('«'.self::plain($this->caught->body).'»');
        }

        $leftAt = $this->released?->place_name;
        if ($leftAt !== null) {
            $mail->line(__('And they have left it again at :place, for the next reader.', ['place' => self::plain($leftAt)]));
        }

        $reason = __('We are writing to you because you registered, released or had this book.');

        return $mail
            ->action(__('See its journal'), route('books.show', $book->code()->formatted()))
            ->line($reason.' '.__('We will never tell you who found it.'))
            ->line('['.__('Stop receiving these notices').']('.self::unsubscribeUrl($notifiable).')');
    }

    public static function unsubscribeUrl(User $user): string
    {
        $expiresAt = now()->addDays(self::UNSUBSCRIBE_DAYS);

        return URL::temporarySignedRoute('notifications.catches.off', $expiresAt, ['user' => $user->id]);
    }

    private function where(string $title, string $zbid): string
    {
        $place = $this->caught->place_name;
        $replacements = ['title' => self::plain($title), 'zbid' => $zbid, 'place' => $place === null ? null : self::plain($place)];

        return match (true) {
            $replacements['place'] === null => __('Someone has found «:title» (:zbid).', $replacements),
            $this->caught->location_kind === LocationKind::City => __('Someone has found «:title» (:zbid) in :place.', $replacements),
            default => __('Someone has found «:title» (:zbid) at :place.', $replacements),
        };
    }

    /**
     * Lo que escribe la gente va al email como texto: sin que su Markdown se
     * convierta en enlaces o formato (el email se escribe en Markdown).
     */
    private static function plain(string $text): string
    {
        return addcslashes($text, '\\`*_{}[]()#+-!|<>~');
    }
}
