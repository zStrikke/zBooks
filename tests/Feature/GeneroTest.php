<?php

use App\Enums\Badge;
use App\Enums\Gender;
use App\Enums\Level;
use App\Models\User;
use App\Notifications\BadgeEarned;
use App\Notifications\LevelReached;
use Illuminate\Support\Str;

/*
| Niveles e insignias según el género (#281): se pregunta al registrarse, es obligatorio y
| no se cambia después. «Prefiero no decirlo» usa el masculino. El género no se enseña.
*/

it('el registro pregunta el género y lo guarda', function () {
    $this->get('/register')->assertSeeText(['Género', 'Femenino', 'Masculino', 'Prefiero no decirlo']);

    registerUser(['gender' => 'female'])->assertSessionHasNoErrors();

    expect(User::sole()->gender)->toBe(Gender::Female);
});

it('sin elegir, el registro dice «Elige una opción» y no crea la cuenta', function () {
    registerUser(['gender' => null])->assertSessionHasErrors(['gender' => 'Elige una opción.']);

    expect(User::count())->toBe(0);
});

it('los niveles se escriben en femenino o en masculino', function (Level $level, string $male, string $female) {
    app()->setLocale('es');

    expect($level->label(Gender::Female))->toBe($female)
        ->and($level->label(Gender::Male))->toBe($male)
        ->and($level->label(Gender::Unspecified))->toBe($male);
})->with([
    [Level::Reader, 'Lector', 'Lectora'],
    [Level::RegularReader, 'Lector habitual', 'Lectora habitual'],
    [Level::Liberator, 'Liberador', 'Liberadora'],
    [Level::BookHunter, 'Cazador de libros', 'Cazadora de libros'],
    [Level::Librarian, 'Bibliotecario', 'Bibliotecaria'],
    [Level::GlobalLibrarian, 'Bibliotecario global', 'Bibliotecaria global'],
]);

it('las insignias con género, en femenino; las neutras, iguales', function (Badge $badge, string $male, string $female) {
    app()->setLocale('es');

    expect($badge->label(Gender::Female))->toBe($female)
        ->and($badge->label(Gender::Unspecified))->toBe($male);
})->with([
    [Badge::Hunter, 'Cazador', 'Cazadora'],
    [Badge::Critic, 'Crítico', 'Crítica'],
    [Badge::Rescuer, 'Rescatador', 'Rescatadora'],
    [Badge::Godparent, 'Padrino', 'Madrina'],
    [Badge::Neighbour, 'Vecino', 'Vecina'],
    [Badge::Globetrotter, 'Trotamundos', 'Trotamundos'],
    [Badge::FirstCatch, 'Primera captura', 'Primera captura'],
]);

it('el perfil y la ficha de una lectora hablan en femenino, sin enseñar el género', function () {
    $lucia = User::factory()->create(['gender' => Gender::Female, 'level' => Level::Liberator]);
    $lucia->badges()->create(['badge' => Badge::Godparent, 'earned_at' => now()]);

    $html = $this->actingAs($lucia)->get('/u/'.$lucia->username)->assertOk()
        ->assertSeeText(['Liberadora · nivel 3', 'Madrina'])
        ->assertDontSeeText('Liberador ·')
        ->getContent();

    expect(Str::contains($html, ['Femenino', 'female']))->toBeFalse();
});

it('el aviso al subir de nivel sale en femenino', function () {
    $lucia = User::factory()->create(['gender' => Gender::Female]);
    $lucia->notify(new LevelReached(Level::Liberator));

    $this->actingAs($lucia)->get('/books')->assertSeeText('Ahora eres Liberadora.');
});

it('el aviso de una insignia también sale en femenino', function () {
    $lucia = User::factory()->create(['gender' => Gender::Female]);
    $lucia->notify(new BadgeEarned(Badge::Godparent));

    $this->actingAs($lucia)->get('/books')->assertSeeText('Madrina');
});

it('en un idioma sin forma en femenino sale el texto de siempre, nunca la clave', function () {
    app()->setLocale('en');

    expect(Level::Liberator->label(Gender::Female))->toBe('Liberator')
        ->and(Badge::Godparent->label(Gender::Female))->toBe('Godparent');
});
