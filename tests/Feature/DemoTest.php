<?php

use App\Actions\Books\FindNearbyBooks;
use App\Actions\Books\TraceJourney;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\DemoSeeder;

/*
| Datos de demostración en Barcelona (#34): `php artisan zbooks:demo` llena el
| mapa, el viaje y «Libros cerca». Personas ficticias y nunca en producción. Solo
| para enseñarlo antes de tener datos de verdad: cada vez empieza de cero (#245).
*/

it('crea personas ficticias, muchos libros y una zona con libros cerca', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();

    $ana = User::where('email', 'ana@'.DemoSeeder::DOMAIN)->firstOrFail();

    expect(User::where('email', 'like', '%@'.DemoSeeder::DOMAIN)->count())->toBe(count(DemoSeeder::GUIDE))
        ->and(Book::count())->toBeGreaterThanOrEqual(40)
        ->and(count(app(FindNearbyBooks::class)->near($ana->homeZone()->firstOrFail())))->toBeGreaterThanOrEqual(15)
        ->and($ana->hasVerifiedEmail())->toBeTrue();
});

it('cada persona de la guía enseña su variante de «Libros cerca»', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();
    $nearby = fn (string $name) => count(app(FindNearbyBooks::class)->near(User::where('username', $name)->firstOrFail()->homeZone()->firstOrFail()));

    expect($nearby('demo_carla'))->toBeLessThan($nearby('demo_ana'))
        ->and($nearby('demo_jordi'))->toBeGreaterThan($nearby('demo_ana'))
        ->and(User::where('username', 'demo_marcos')->firstOrFail()->homeZone()->firstOrFail()->is_active)->toBeFalse()
        ->and(User::where('username', 'demo_lucia')->firstOrFail()->homeZone()->exists())->toBeFalse();
});

it('trae todas las variantes del viaje', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();
    $journey = fn (string $title) => app(TraceJourney::class)->trace(Book::whereHas('work', fn ($q) => $q->where('title', $title))->firstOrFail());
    $places = fn (string $title) => array_map(fn ($stop) => $stop->hasPlace(), $journey($title)->stops);

    expect($journey('La sombra del viento')->km)->toBeGreaterThan(100)
        ->and($journey('La vuelta al mundo en 80 días')->km)->toBeGreaterThan(700)
        ->and($journey('Las ciudades invisibles')->km)->toBeLessThan(10)
        ->and($places('El nombre de la rosa'))->toBe([true, false, false, false, true, true])
        ->and($places('Demian')[0])->toBeFalse()
        ->and($journey('Rayuela')->isWithReader())->toBeTrue()
        ->and($journey('Los pilares de la Tierra')->approximate)->toBeTrue();
});

it('reparte las fechas en los últimos meses, para ver franjas y fechas sin franja', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();

    $dates = JournalEntry::pluck('created_at');

    expect($dates->min()->lt(now()->subDays(30)))->toBeTrue()
        ->and($dates->max()->gt(now()->subDays(7)))->toBeTrue();
});

it('si ya hay una demo, no la duplica: pide empezar de cero con make demo (#245)', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();
    $counts = [User::count(), Work::count(), Book::count(), JournalEntry::count()];

    $this->artisan('zbooks:demo')->expectsOutputToContain('make demo')->assertFailed();

    expect([User::count(), Work::count(), Book::count(), JournalEntry::count()])->toBe($counts);
});

it('nunca en producción', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('zbooks:demo')->assertFailed();

    expect(User::where('email', 'like', '%@'.DemoSeeder::DOMAIN)->count())->toBe(0);
})->group('critico');

it('en producción no borra nada, tampoco con --fresh (#245)', function () {
    app()->detectEnvironment(fn () => 'production');
    $user = User::factory()->create();

    $this->artisan('zbooks:demo', ['--fresh' => true])->assertFailed();

    expect($user->fresh())->not->toBeNull();
})->group('critico');
