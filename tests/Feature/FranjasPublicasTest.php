<?php

use App\Privacy\DayPeriod;
use App\Privacy\PublicMoment;
use Carbon\CarbonImmutable;

/*
| Fecha y franja públicas (#33, ADR-0010): nunca la hora exacta
*/

beforeEach(function () {
    config(['app.display_timezone' => 'Europe/Madrid']);
    app()->setLocale('es');
});

it('reparte las horas en las franjas de España', function (int $hora, DayPeriod $franja) {
    expect(DayPeriod::fromHour($hora))->toBe($franja);
})->with([
    'medianoche' => [0, DayPeriod::EarlyMorning],
    'las 6' => [6, DayPeriod::EarlyMorning],
    'las 7' => [7, DayPeriod::Morning],
    'las 13' => [13, DayPeriod::Morning],
    'las 14' => [14, DayPeriod::Afternoon],
    'las 20' => [20, DayPeriod::Afternoon],
    'las 21' => [21, DayPeriod::Night],
    'las 23' => [23, DayPeriod::Night],
]);

it('usa la hora de España, no la UTC con la que se guarda', function () {
    // 13:30 UTC del 28 de noviembre son las 14:30 en Madrid: tarde, no mañana
    $momento = PublicMoment::of(CarbonImmutable::parse('2026-11-28 13:30', 'UTC'), CarbonImmutable::parse('2026-11-28 18:00', 'UTC'));

    expect($momento->period())->toBe(DayPeriod::Afternoon)
        ->and($momento->on())->toBe('2026-11-28')
        ->and($momento->label())->toBe('28 nov. 2026 · tarde')
        ->and($momento->label())->not->toMatch('/\d{1,2}:\d{2}/');
})->group('critico');

it('la fecha también es la de España: las 23:30 UTC ya son mañana en Madrid', function () {
    $momento = PublicMoment::of(CarbonImmutable::parse('2026-11-28 23:30', 'UTC'), CarbonImmutable::parse('2026-11-29 10:00', 'UTC'));

    expect($momento->on())->toBe('2026-11-29')->and($momento->period())->toBe(DayPeriod::EarlyMorning);
});

it('pasados 30 días, solo la fecha', function () {
    $ahora = CarbonImmutable::parse('2026-11-28 12:00', 'UTC');

    expect(PublicMoment::of($ahora->subDays(29), $ahora)->period())->not->toBeNull()
        ->and(PublicMoment::of($ahora->subDays(31), $ahora)->period())->toBeNull()
        ->and(PublicMoment::of($ahora->subDays(31), $ahora)->label())->toBe('28 oct. 2026');
})->group('critico');
