<?php

namespace App\Enums;

/**
 * Insignias (#269): pequeños logros por lo que pasa con tus libros. Los umbrales
 * están en `config/zbooks.php` (`badges`); las reglas, en BadgeCriteria.
 */
enum Badge: string
{
    case FirstFlight = 'first_flight';
    case FirstCatch = 'first_catch';
    case Hunter = 'hunter';
    case Globetrotter = 'globetrotter';
    case Marathon = 'marathon';
    case Critic = 'critic';
    case Relay = 'relay';
    case Rescuer = 'rescuer';
    case Godparent = 'godparent';
    case Neighbour = 'neighbour';
    case Chronicler = 'chronicler';

    /** El umbral de la configuración: capturas, km, reseñas, días, lectores, liberaciones o comentarios */
    public function threshold(): int
    {
        return (int) config("zbooks.badges.{$this->value}", 1);
    }

    public function label(): string
    {
        return match ($this) {
            self::FirstFlight => __('First flight'),
            self::FirstCatch => __('First catch'),
            self::Hunter => __('Hunter'),
            self::Globetrotter => __('Globetrotter'),
            self::Marathon => __('Marathon'),
            self::Critic => __('Critic'),
            self::Relay => __('Relay'),
            self::Rescuer => __('Rescuer'),
            self::Godparent => __('Godparent'),
            self::Neighbour => __('Neighbour'),
            self::Chronicler => __('Chronicler'),
        };
    }
}
