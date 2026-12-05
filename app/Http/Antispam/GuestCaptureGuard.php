<?php

namespace App\Http\Antispam;

use App\Models\Book;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Antispam de la captura sin cuenta (#131), en su forma más simple. Además de
 * que el ZBID no se puede adivinar (ADR-0015) y del límite por IP de la ruta:
 *
 * - un campo trampa que una persona no ve y un bot rellena;
 * - un tiempo mínimo entre abrir el formulario y enviarlo;
 * - un máximo de capturas de invitados por libro y hora. Solo cuentan las que se
 *   guardan (#205): check() reserva el intento de forma atómica, así que capturas a
 *   la vez no se pasan del máximo, y refund() lo devuelve si la captura falla.
 */
class GuestCaptureGuard
{
    /** Nombre del campo trampa: parece uno de verdad */
    public const HONEYPOT = 'website';

    public const STARTED = 'started';

    public const MIN_SECONDS = 3;

    public const PER_BOOK_PER_HOUR = 3;

    private const DECAY_SECONDS = 3600;

    /**
     * Lo que lleva el formulario para medir el tiempo: la hora de abrirlo, cifrada
     *
     * Why this way: cifrada para que un bot no pueda poner una hora vieja y saltarse
     * la espera mínima.
     */
    public static function startedToken(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    /**
     * @throws ValidationException si parece un bot
     * @throws TooManyRequestsHttpException si el libro ya tiene demasiadas capturas de invitados
     */
    public function check(Request $request, Book $book): void
    {
        if (filled($request->input(self::HONEYPOT)) || ! $this->tookLongEnough($request)) {
            throw ValidationException::withMessages([
                'book' => __('We could not save it. Wait a moment and try again.'),
            ]);
        }

        // hit() suma y devuelve el total en un paso: dos peticiones a la vez no leen el mismo
        if (RateLimiter::hit(self::key($book), self::DECAY_SECONDS) > self::PER_BOOK_PER_HOUR) {
            RateLimiter::decrement(self::key($book), self::DECAY_SECONDS);

            throw new TooManyRequestsHttpException(RateLimiter::availableIn(self::key($book)));
        }
    }

    /** La captura reservada en check() no se ha guardado: el intento vuelve al libro */
    public function refund(Book $book): void
    {
        RateLimiter::decrement(self::key($book), self::DECAY_SECONDS);
    }

    private static function key(Book $book): string
    {
        return 'guest-capture:'.$book->id;
    }

    private function tookLongEnough(Request $request): bool
    {
        try {
            $startedAt = (int) Crypt::decryptString((string) $request->input(self::STARTED));
        } catch (DecryptException) {
            return false;
        }

        return now()->getTimestamp() - $startedAt >= self::MIN_SECONDS;
    }
}
