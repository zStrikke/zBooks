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
| mapa, el viaje y «Libros cerca». Personas ficticias, nunca en producción y sin
| duplicar nada si se ejecuta dos veces.
*/

it('crea usuarios ficticios, libros con viaje y una zona con libros cerca', function () {
    $this->artisan('zbooks:demo')->assertSuccessful();

    $ana = User::where('email', 'ana@'.DemoSeeder::DOMAIN)->firstOrFail();
    $shadow = Book::whereHas('work', fn ($q) => $q->where('title', 'La sombra del viento'))->firstOrFail();

    expect(User::where('email', 'like', '%@'.DemoSeeder::DOMAIN)->count())->toBe(4)
        ->and(app(FindNearbyBooks::class)->near($ana->homeZone()->firstOrFail()))->not->toBeEmpty()
        ->and(app(TraceJourney::class)->trace($shadow)->km)->toBeGreaterThan(100)
        ->and($ana->hasVerifiedEmail())->toBeTrue();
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
