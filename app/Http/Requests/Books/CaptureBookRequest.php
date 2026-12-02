<?php

namespace App\Http\Requests\Books;

use App\Actions\Books\CaptureBook;
use App\Actions\Books\ReleaseBook;
use App\Http\Antispam\GuestCaptureGuard;
use App\Http\Requests\Concerns\AcceptsPhoto;
use App\Rules\NoLinks;
use Illuminate\Validation\Rule;

/**
 * Capturar (#130, #131): cualquiera, con o sin cuenta. Que no lo tenga ya quien
 * captura es una regla de dominio y la comprueba CaptureBook. El antispam de los
 * invitados lee la petición (campo trampa y hora cifrada), así que se queda aquí,
 * en la capa HTTP, después de validar (#195): la API tendrá el suyo. Reserva un intento
 * del máximo por libro; si la captura falla, BookController::capture lo devuelve (#205).
 */
class CaptureBookRequest extends BookRequest
{
    use AcceptsPhoto;

    public function authorize(): bool
    {
        // Busca el libro antes de validar: si no existe, 404
        $this->book();

        return true;
    }

    /** Después de validar: un invitado pasa por el antispam */
    protected function passedValidation(): void
    {
        if ($this->user() === null) {
            app(GuestCaptureGuard::class)->check($this, $this->book());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::rulesFor(guest: $this->user() === null, photos: (bool) $this->user()?->hasVerifiedEmail());
    }

    /**
     * @return array<string, mixed>
     */
    public static function rulesFor(bool $guest = true, bool $photos = true): array
    {
        $place = ['string', 'max:'.ReleaseBook::PLACE_MAX, new NoLinks];
        $rules = [
            'comment' => ['nullable', 'string', 'max:'.CaptureBook::COMMENT_MAX, new NoLinks],
            'found' => ['required', Rule::in(CaptureBook::FOUND)],
            'found_latitude' => ['exclude_if:found,none', 'required', 'numeric', 'between:-90,90'],
            'found_longitude' => ['exclude_if:found,none', 'required', 'numeric', 'between:-180,180'],
            'found_place' => ['exclude_if:found,none', 'required', ...$place],
            'outcome' => ['required', Rule::in(CaptureBook::OUTCOMES)],
            'left_latitude' => ['exclude_unless:outcome,left', 'required', 'numeric', 'between:-90,90'],
            'left_longitude' => ['exclude_unless:outcome,left', 'required', 'numeric', 'between:-180,180'],
            'left_place' => ['exclude_unless:outcome,left', 'required', ...$place],
            // La foto (#217), solo de miembros verificados: a los demás se les ignora
            'photo' => $photos ? self::photoRules() : ['exclude'],
        ];

        // El email para reclamarla (#132): solo un invitado que se lo queda. No se guarda.
        return $guest
            ? [...$rules, 'email' => ['exclude_unless:outcome,keep', 'nullable', 'string', 'email', 'max:254']]
            : $rules;
    }
}
