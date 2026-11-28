<?php

namespace App\Privacy;

/**
 * Franja del día que se enseña en público en lugar de la hora (ADR-0010): los
 * cortes que se usan al hablar en España.
 */
enum DayPeriod: string
{
    case EarlyMorning = 'early_morning';
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Night = 'night';

    public static function fromHour(int $hour): self
    {
        return match (true) {
            $hour < 7 => self::EarlyMorning,
            $hour < 14 => self::Morning,
            $hour < 21 => self::Afternoon,
            default => self::Night,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::EarlyMorning => __('early morning'),
            self::Morning => __('morning'),
            self::Afternoon => __('afternoon'),
            self::Night => __('night'),
        };
    }
}
