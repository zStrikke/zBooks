<?php

namespace App\Privacy;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Cuándo pasó algo, tal como se puede enseñar en público (#33, ADR-0010): la
 * fecha y la franja del día, nunca la hora. Pasados 30 días, solo la fecha.
 *
 * Why this way: la hora exacta se guarda (UTC) para ordenar y moderar; esta es la
 * única forma de enseñarla. Con la hora, cruzando las capturas de un libro se
 * podría saber cuándo pasa alguien por un sitio. La web la usa ya; la API (v0.11.0) expondrá on() y period().
 */
readonly class PublicMoment
{
    public const DATE_ONLY_AFTER_DAYS = 30;

    private function __construct(
        private CarbonImmutable $local,
        private ?DayPeriod $period,
    ) {}

    public static function of(DateTimeInterface $at, ?DateTimeInterface $now = null): self
    {
        $timezone = (string) config('app.display_timezone');
        $local = CarbonImmutable::instance($at)->setTimezone($timezone);
        $currentTime = CarbonImmutable::instance($now ?? now())->setTimezone($timezone);

        $isRecent = $local->greaterThan($currentTime->subDays(self::DATE_ONLY_AFTER_DAYS));

        return new self($local, $isRecent ? DayPeriod::fromHour($local->hour) : null);
    }

    /** Solo la fecha, aunque sea reciente: lo que no hizo nadie a una hora, como la marca «Perdido» (#225) */
    public function withoutPeriod(): self
    {
        return new self($this->local, null);
    }

    /** La fecha, sin hora: 2026-11-28 */
    public function on(): string
    {
        return $this->local->toDateString();
    }

    public function period(): ?DayPeriod
    {
        return $this->period;
    }

    /** «28 nov. 2026 · tarde», o «28 nov 2026» pasados 30 días */
    public function label(): string
    {
        $date = $this->local->locale(app()->getLocale())->translatedFormat('j M Y');

        return $this->period === null ? $date : $date.' · '.$this->period->label();
    }
}
