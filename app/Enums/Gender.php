<?php

namespace App\Enums;

use Illuminate\Support\Facades\Lang;

/**
 * El género que cada persona elige al registrarse (#281), solo para escribir bien sus
 * niveles e insignias: «Liberadora» o «Liberador». No se enseña en ningún sitio y no se
 * cambia después (decisión del PO). Unspecified («Prefiero no decirlo») usa el masculino.
 */
enum Gender: string
{
    case Female = 'female';
    case Male = 'male';
    case Unspecified = 'unspecified';

    /** Lo que se lee en el registro */
    public function label(): string
    {
        return match ($this) {
            self::Female => __('Female'),
            self::Male => __('Male'),
            self::Unspecified => __('I prefer not to say'),
        };
    }

    public function isFemale(): bool
    {
        return $this === self::Female;
    }

    /**
     * La forma en femenino de un texto, con su clave «… (female)» (#281). En un idioma que
     * no la traduce (el inglés no tiene género), el texto de siempre, nunca la clave.
     */
    public static function femaleOr(string $text): string
    {
        $key = $text.' (female)';

        return Lang::has($key) ? __($key) : __($text);
    }
}
