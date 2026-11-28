<?php

namespace App\Books;

use App\Models\JournalEntry;
use App\Notifications\ClaimYourCatch;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Enlaces para reclamar una captura hecha sin cuenta (#132). El email no se
 * guarda: se usa una vez para enviar el enlace y solo queda el hash del token.
 * El enlace caduca a los 30 días y sirve una sola vez.
 */
class ClaimLinks
{
    public const DAYS = 30;

    public static function send(JournalEntry $caught, string $email): void
    {
        $token = Str::random(48);

        $caught->forceFill([
            'claim_token_hash' => self::hash($token),
            'claim_expires_at' => now()->addDays(self::DAYS),
        ])->save();

        Notification::route('mail', $email)
            ->notify((new ClaimYourCatch($caught, $token))->locale(app()->getLocale()));
    }

    /** La captura de un token, si existe y aún no se ha reclamado (caducada o no) */
    public static function find(string $token): ?JournalEntry
    {
        return JournalEntry::query()
            ->where('claim_token_hash', self::hash($token))
            ->where('by_guest', true)
            ->first();
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
