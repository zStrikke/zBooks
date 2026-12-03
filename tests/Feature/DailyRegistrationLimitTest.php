<?php

use App\Enums\Role;
use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Carbon;

/*
| Registrar como mucho 3 libros al día (#265): por día natural en hora de Madrid,
| solo los que has registrado tú, para todo el mundo
*/

beforeEach(function () {
    $this->user = User::factory()->create();
    // 3 de diciembre, 12:00 en Madrid
    $this->travelTo(Carbon::parse('2026-12-03 11:00:00', 'UTC'));
});

/** Libros que el miembro registró en un momento dado (en UTC) */
function registeredAt(User $user, string $utc, int $count = 1): void
{
    Book::factory()->count($count)->create(['registered_by' => $user->id, 'created_at' => Carbon::parse($utc, 'UTC')]);
}

it('el cuarto del día no se registra y se queda lo escrito', function () {
    registeredAt($this->user, '2026-12-03 08:00:00', 3);

    $this->actingAs($this->user)->from('/books/new')
        ->post('/books', bookData(['title' => 'El cuarto']))
        ->assertRedirect('/books/new')
        ->assertSessionHasErrors(['daily_limit' => 'Puedes registrar hasta 3 libros al día.'])
        ->assertSessionHasInput('title', 'El cuarto');

    expect(Book::count())->toBe(3);
});

it('con el tope alcanzado, el formulario lo dice antes de enviarlo', function () {
    registeredAt($this->user, '2026-12-03 08:00:00', 3);

    $this->actingAs($this->user)->get('/books/new')
        ->assertSeeText(['Puedes registrar hasta 3 libros al día.', 'Ya llevas 3 hoy. Vuelve mañana.'])
        ->assertDontSeeText('lo que has escrito');
});

it('tras enviar el cuarto, recuerda que lo escrito se queda', function () {
    registeredAt($this->user, '2026-12-03 08:00:00', 3);

    $this->actingAs($this->user)->from('/books/new')->followingRedirects()
        ->post('/books', bookData(['title' => 'El cuarto']))
        ->assertSeeText('Ya llevas 3 hoy. Vuelve mañana: lo que has escrito se queda aquí.')
        ->assertSee('value="El cuarto"', false);
});

it('un libro borrado sigue contando: no devuelve su hueco', function () {
    registeredAt($this->user, '2026-12-03 08:00:00', 3);
    Book::query()->first()->delete();

    $this->actingAs($this->user)->post('/books', bookData())->assertSessionHasErrors('daily_limit');
});

it('si se baja el tope, dice cuántos llevas de verdad', function () {
    registeredAt($this->user, '2026-12-03 08:00:00', 3);
    config(['zbooks.books.daily_limit' => 1]);

    $this->actingAs($this->user)->get('/books/new')->assertSeeText('Ya llevas 3 hoy.');
});

it('el día empieza a medianoche en Madrid, no en UTC', function () {
    // 23:50 del día 3 en Madrid: ayer, visto desde las 00:10 del día 4
    registeredAt($this->user, '2026-12-03 22:50:00', 3);
    $this->travelTo(Carbon::parse('2026-12-03 23:10:00', 'UTC'));

    $this->actingAs($this->user)->post('/books', bookData())->assertSessionHasNoErrors();

    expect(Book::count())->toBe(4);
});

it('solo cuenta los que has registrado tú', function () {
    registeredAt(User::factory()->create(), '2026-12-03 08:00:00', 3);
    // Uno que tienes porque lo capturaste no lo registraste tú
    Book::factory()->count(3)->create(['current_holder_id' => $this->user->id, 'created_at' => now()]);

    $this->actingAs($this->user)->post('/books', bookData())->assertSessionHasNoErrors();
});

it('vale también para admin y moderadores', function (Role $role) {
    $staff = User::factory()->withRole($role)->create();
    registeredAt($staff, '2026-12-03 08:00:00', 3);

    $this->actingAs($staff)->post('/books', bookData())->assertSessionHasErrors('daily_limit');
})->with([Role::Admin, Role::Moderator]);

it('el tope sale de la configuración', function () {
    config(['zbooks.books.daily_limit' => 1]);
    registeredAt($this->user, '2026-12-03 08:00:00');

    $this->actingAs($this->user)->post('/books', bookData())
        ->assertSessionHasErrors(['daily_limit' => 'Puedes registrar hasta 1 libro al día.']);
});

describe('cuántos te quedan hoy', function () {
    it('lo dice cuando ya has registrado alguno', function (int $registered, string $text) {
        registeredAt($this->user, '2026-12-03 08:00:00', $registered);

        $this->actingAs($this->user)->get('/books/new')->assertSeeText($text);
    })->with([
        'uno' => [1, 'Hoy puedes registrar 2 libros más.'],
        'dos' => [2, 'Hoy puedes registrar 1 libro más.'],
    ]);

    it('sin ninguno hoy no dice nada', function () {
        $this->actingAs($this->user)->get('/books/new')
            ->assertDontSeeText('Hoy puedes registrar')
            ->assertDontSeeText('Puedes registrar hasta');
    });
});
