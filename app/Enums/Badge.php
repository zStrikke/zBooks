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

    /** El dibujo de su sello (SVG de 24×24, trazo): lo pinta la vista, que pone el <svg> */
    public function icon(): string
    {
        return match ($this) {
            self::FirstFlight => '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/>',
            self::FirstCatch => '<path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5z"/><path d="m9 10 2 2 4-4"/>',
            self::Hunter => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
            self::Globetrotter => '<circle cx="12" cy="12" r="9.5"/><path d="M2.5 12h19"/><path d="M12 2.5a14.5 14.5 0 0 1 0 19 14.5 14.5 0 0 1 0-19z"/>',
            self::Marathon => '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
            self::Critic => '<path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/>',
            self::Relay => '<path d="m17 2 4 4-4 4"/><path d="M3 12v-2a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 12v2a4 4 0 0 1-4 4H3"/>',
            self::Rescuer => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m5.6 5.6 3.6 3.6M14.8 14.8l3.6 3.6M18.4 5.6l-3.6 3.6M9.2 14.8l-3.6 3.6"/>',
            self::Godparent => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1.5a4.5 4.5 0 0 1 4.5-4.5h4a4.5 4.5 0 0 1 4.5 4.5V20"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M21.5 20v-1.5a4.5 4.5 0 0 0-3-4.2"/>',
            self::Neighbour => '<path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
            self::Chronicler => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        };
    }

    /** Su nombre según el género de quien la tiene (#281); las neutras no cambian */
    public function label(Gender $gender): string
    {
        return ($gender->isFemale() ? $this->femaleLabel() : null) ?? match ($this) {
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

    /** Solo las que tienen género; las demás, null (se usa la de siempre) */
    private function femaleLabel(): ?string
    {
        return match ($this) {
            self::Hunter => Gender::femaleOr('Hunter'),
            self::Critic => Gender::femaleOr('Critic'),
            self::Rescuer => Gender::femaleOr('Rescuer'),
            self::Godparent => Gender::femaleOr('Godparent'),
            self::Neighbour => Gender::femaleOr('Neighbour'),
            default => null,
        };
    }
}
