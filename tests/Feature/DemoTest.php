<?php

use App\Actions\Books\FindNearbyBooks;
use App\Actions\Books\TraceJourney;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\DemoSeeder;

/*
| Datos de demostración en Barcelona (#34): `php artisan zbooks:demo` llena el
| mapa, el viaje y «Libros cerca». Personas ficticias, nunca en producción y sin
| duplicar nada si se ejecuta dos veces.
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

it('ejecutarlo dos veces no duplica nada', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();
    $counts = [User::count(), Work::count(), Book::count(), JournalEntry::count()];

    $this->artisan('zbooks:demo')->assertSuccessful();

    expect([User::count(), Work::count(), Book::count(), JournalEntry::count()])->toBe($counts);
});

it('se rehace aunque sus libros tengan reseñas y reportes (#245)', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();
    $ana = User::where('username', 'demo_ana')->firstOrFail();
    $book = Book::where('current_holder_id', $ana->id)->firstOrFail();
    $review = Review::factory()->for($book)->create(['user_id' => $ana->id]);
    $outsider = User::factory()->create();
    $review->reports()->create(['user_id' => $outsider->id, 'reason' => 'spam']);
    $book->journalEntries()->firstOrFail()->reports()->create(['user_id' => $outsider->id, 'reason' => 'spam']);

    $this->artisan('zbooks:demo')->assertSuccessful();

    expect(Review::withTrashed()->whereKey($review->id)->exists())->toBeFalse()
        ->and(Report::count())->toBe(0)
        ->and($outsider->fresh())->not->toBeNull();
});

it('no toca los datos de verdad: solo rehace los de la demo', function () {
    $real = User::factory()->create(['email' => 'real@example.com']);
    $book = Book::factory()->for(Work::factory())->create(['registered_by' => $real->id, 'current_holder_id' => $real->id]);

    $this->artisan('zbooks:demo')->assertSuccessful();
    $this->artisan('zbooks:demo')->assertSuccessful();

    expect($real->fresh())->not->toBeNull()->and($book->fresh())->not->toBeNull();
});

it('nunca en producción', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('zbooks:demo')->assertFailed();

    expect(User::where('email', 'like', '%@'.DemoSeeder::DOMAIN)->count())->toBe(0);
})->group('critico');
