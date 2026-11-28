<?php

namespace App\Enums;

/** Estado físico del ejemplar, que elige quien lo registra (#108) */
enum BookCondition: string
{
    case New = 'new';
    case Good = 'good';
    case Used = 'used';
    case Worn = 'worn';

    public function label(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Good => __('Good'),
            self::Used => __('Used'),
            self::Worn => __('Worn'),
        };
    }
}
