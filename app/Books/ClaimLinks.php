<?php

namespace App\Books;

use App\Models\JournalEntry;
use App\Notifications\ClaimYourCatch;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Enlaces para reclamar una captura hecha sin cuenta (#132). Why this way: el email
 * no se guarda: se usa una vez para enviar el enlace y solo queda el hash del token,
 * como en el «olvidé mi contraseña»: quien lea la base de datos no puede reclamar nada.
 * El enlace caduca a los 30 días y sirve una sola vez.
 *
 * El enlace lleva además el email cifrado (#155), para que el registro salga
 * con él puesto: así solo existe en el mensaje que ya tiene la persona.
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
            ->notify((new ClaimYourCatch($caught, $token, self::sealEmail($email)))->locale(app()->getLocale()));
    }

    /** La captura de un token, si existe y aún no se ha reclamado (caducada o no) */
    public static function find(string $token): ?JournalEntry
    {
        return JournalEntry::query()
            ->where('claim_token_hash', self::hash($token))
            ->where('by_guest', true)
            ->first();
    }

    /** El email cifrado que viaja en el enlace: nunca en claro en una URL */
    public static function sealEmail(string $email): string
    {
        return Crypt::encryptString($email);
    }

    /**
     * El email del enlace, si es auténtico; si lo han tocado, nada
     *
     * Good for learning: Crypt cifra con AES y firma con un MAC, así que un valor
     * manipulado no se descifra a otra cosa: lanza DecryptException.
     */
    public static function emailFromLink(mixed $sealed): ?string
    {
        if (! is_string($sealed) || $sealed === '') {
            return null;
        }

        try {
            $email = Crypt::decryptString($sealed);
        } catch (DecryptException) {
            return null;
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) === false ? null : $email;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
