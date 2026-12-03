<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Aviso tras una acción (#276): el controlador manda la frase y dónde va
 * (`->with(Notice::at('book', $text))`) y la página marca el sitio con
 * `<x-notice at="book" />`. Si la página no tiene ese sitio, el layout lo
 * pinta en la banda de arriba (`Notice::banner()`): nunca se pierde.
 */
final class Notice extends Component
{
    private const string KEY = 'notice';

    /** Se apunta en la petición que el aviso ya tiene sitio, para que la banda no lo repita */
    private const string SHOWN = 'notice.shown';

    public readonly ?string $text;

    public function __construct(public readonly string $at)
    {
        $notice = self::current();
        $this->text = $notice !== null && $notice['at'] === $at ? $notice['text'] : null;
    }

    /**
     * Lo que se manda a la sesión con `->with()`
     *
     * @return array{notice: array{at: string, text: string}}
     */
    public static function at(string $at, string $text): array
    {
        return [self::KEY => ['at' => $at, 'text' => $text]];
    }

    /**
     * Lo que pinta la banda del layout (#259): la frase que manda Fortify y el aviso que
     * ninguna página ha enseñado. El layout lo pregunta después de pintar la página.
     * Un código (`password-updated`) o una clave sin traducir (`passwords.sent`) nunca sale.
     *
     * @return list<string>
     */
    public static function banner(): array
    {
        $status = session('status');
        $sentence = is_string($status) && preg_match('/^[a-z0-9]+([._-][a-z0-9]+)*$/', $status) !== 1 ? $status : null;
        $unshown = request()->attributes->get(self::SHOWN) === true ? null : self::current()['text'] ?? null;

        return array_values(array_filter([$sentence, $unshown]));
    }

    public function shouldRender(): bool
    {
        return $this->text !== null;
    }

    public function render(): View
    {
        request()->attributes->set(self::SHOWN, true);

        return view('components.notice');
    }

    /** @return array{at: string, text: string}|null */
    private static function current(): ?array
    {
        $notice = session(self::KEY);

        return is_array($notice) && is_string($notice['at'] ?? null) && is_string($notice['text'] ?? null) ? $notice : null;
    }
}
