<?php

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
| Reseñar un ejemplar (#221): mientras está en tu estantería, una por persona y
| ejemplar, firmada «un lector» (ADR-0010). Se corrige 5 minutos y se borra cuando quieras.
*/

const GOOD_REVIEW = 'Lo encontré con una esquina mojada, pero me atrapó desde la primera página.';

beforeEach(function () {
    $this->reader = User::factory()->create(['username' => 'marta_lee']);
    $this->book = Book::factory()->create(['registered_by' => $this->reader->id, 'current_holder_id' => $this->reader->id]);
    $this->zbid = $this->book->code()->formatted();
});

function postReview(User $user, Book $book, array $data = []): TestResponse
{
    return test()->actingAs($user)
        ->from("/b/{$book->code()->formatted()}")
        ->post("/b/{$book->code()->formatted()}/review", ['rating' => 4, 'body' => GOOD_REVIEW, ...$data]);
}

it('quien lo tiene en su estantería ve el formulario para reseñarlo', function () {
    $this->actingAs($this->reader)->get("/b/{$this->zbid}")
        ->assertOk()
        ->assertSee('Publicar reseña');
});

it('publica la reseña y la ficha la enseña: el autor ve «Tú»', function () {
    postReview($this->reader, $this->book)->assertRedirect("/b/{$this->zbid}#reviews");

    expect(Review::sole())->rating->toBe(4)->body->toBe(GOOD_REVIEW)->user_id->toBe($this->reader->id);
    $this->actingAs($this->reader)->get("/b/{$this->zbid}")
        ->assertSee(GOOD_REVIEW)
        ->assertSeeText('Tú')
        ->assertDontSee('Publicar reseña');
});

it('los demás la ven firmada «un lector», nunca con el nombre ni la hora (ADR-0010)', function () {
    postReview($this->reader, $this->book);
    $this->travelTo(now()->addDay());

    $this->actingAs(User::factory()->create())->get("/b/{$this->zbid}")
        ->assertSee(GOOD_REVIEW)
        ->assertSee('Un lector')
        ->assertSee(Review::sole()->created_at->locale('es')->translatedFormat('M Y'))
        ->assertDontSee('marta_lee')
        ->assertDontSee('Publicar reseña');
});

it('un capturador que se queda el libro también puede reseñarlo', function () {
    $finder = User::factory()->create();
    $this->book->forceFill(['status' => BookStatus::Caught, 'current_holder_id' => $finder->id])->save();

    postReview($finder, $this->book)->assertRedirect();

    expect(Review::sole()->user_id)->toBe($finder->id);
});

it('quien no lo tiene en su estantería no puede reseñarlo', function () {
    $other = User::factory()->create();

    $this->actingAs($other)->get("/b/{$this->zbid}")->assertDontSee('Publicar reseña');
    postReview($other, $this->book)->assertNotFound();

    expect(Review::count())->toBe(0);
});

it('un libro liberado no se reseña: tampoco quien lo dejó', function () {
    $this->book->forceFill(['status' => BookStatus::Released, 'current_holder_id' => null])->save();

    postReview($this->reader, $this->book)->assertNotFound();
});

it('sin sesión o sin verificar el email, no se reseña', function () {
    $this->post("/b/{$this->zbid}/review", ['rating' => 4, 'body' => GOOD_REVIEW])->assertRedirect('/login');

    $unverified = User::factory()->unverified()->create();
    $this->book->forceFill(['current_holder_id' => $unverified->id])->save();
    postReview($unverified, $this->book)->assertRedirect(route('verification.notice'));

    expect(Review::count())->toBe(0);
});

it('una sola reseña por persona y ejemplar', function () {
    postReview($this->reader, $this->book);
    postReview($this->reader, $this->book, ['body' => 'Otra opinión distinta sobre el mismo ejemplar, ya van dos.'])
        ->assertRedirect("/b/{$this->zbid}#reviews")
        ->assertSessionHasErrors('review');

    // Sin formulario en la ficha, el aviso sale en la sección de reseñas
    $this->followingRedirects();
    postReview($this->reader, $this->book, ['body' => 'Y una tercera opinión, desde otra pestaña que seguía abierta.'])
        ->assertSee('Ya has reseñado este ejemplar.');
    expect(Review::count())->toBe(1);
});

it('valida la valoración y el texto', function (array $data, string $field) {
    // Vuelve a las reseñas, no a lo alto de la ficha: el error está junto al formulario
    postReview($this->reader, $this->book, $data)
        ->assertRedirect("/b/{$this->zbid}#reviews")
        ->assertSessionHasErrors($field);

    expect(Review::count())->toBe(0);
})->with([
    'sin valoración' => [['rating' => null], 'rating'],
    'valoración 0' => [['rating' => 0], 'rating'],
    'valoración 6' => [['rating' => 6], 'rating'],
    'sin texto' => [['body' => ''], 'body'],
    'texto corto' => [['body' => 'Me gustó mucho.'], 'body'],
    'texto largo' => [['body' => str_repeat('a', Review::BODY_MAX + 1)], 'body'],
    'con enlaces' => [['body' => 'Mirad mi web, que tengo más libros: www.ejemplo.com, de verdad.'], 'body'],
]);

it('el autor la corrige en los 5 minutos siguientes', function () {
    postReview($this->reader, $this->book);
    $this->travelTo(now()->addMinutes(4));

    $this->actingAs($this->reader)->get("/b/{$this->zbid}/review/edit")->assertOk()->assertSee(GOOD_REVIEW);
    $this->actingAs($this->reader)
        ->patch("/b/{$this->zbid}/review", ['rating' => 5, 'body' => 'Corregida: me atrapó desde la primera página, una maravilla.'])
        ->assertRedirect("/b/{$this->zbid}#reviews");

    expect(Review::sole())->rating->toBe(5)->body->toStartWith('Corregida');
});

it('pasados los 5 minutos ya no se corrige', function () {
    postReview($this->reader, $this->book);
    $this->travelTo(now()->addMinutes(6));

    $this->actingAs($this->reader)->get("/b/{$this->zbid}")->assertDontSee(route('books.review.edit', $this->zbid), false);
    $this->actingAs($this->reader)->get("/b/{$this->zbid}/review/edit")->assertForbidden();
    $this->actingAs($this->reader)
        ->patch("/b/{$this->zbid}/review", ['rating' => 1, 'body' => 'Intento cambiarla cuando ya no se puede corregir.'])
        ->assertForbidden();

    expect(Review::sole()->rating)->toBe(4);
});

it('sin reseña propia no hay nada que corregir ni borrar', function () {
    $this->actingAs($this->reader)->get("/b/{$this->zbid}/review/edit")->assertNotFound();
    $this->actingAs($this->reader)->delete("/b/{$this->zbid}/review")->assertNotFound();
});

it('el autor la borra cuando quiera y queda el aviso, sin el texto', function () {
    postReview($this->reader, $this->book);
    $this->travelTo(now()->addMonth());

    $this->actingAs($this->reader)->delete("/b/{$this->zbid}/review")->assertRedirect("/b/{$this->zbid}#reviews");

    expect(Review::count())->toBe(0)->and(Review::withTrashed()->sole()->body)->toBe(GOOD_REVIEW);
    $this->get("/b/{$this->zbid}")
        ->assertSee('Reseña borrada por el usuario')
        ->assertDontSee(GOOD_REVIEW);
});

it('borrada, no se vuelve a reseñar el mismo ejemplar', function () {
    postReview($this->reader, $this->book);
    $this->actingAs($this->reader)->delete("/b/{$this->zbid}/review");

    $this->actingAs($this->reader)->get("/b/{$this->zbid}")->assertDontSee('Publicar reseña');
    postReview($this->reader, $this->book)->assertSessionHasErrors('review');

    expect(Review::withTrashed()->count())->toBe(1);
});

it('al liberar el libro, la reseña se queda y el autor aún puede borrarla', function () {
    postReview($this->reader, $this->book);
    $this->book->forceFill(['status' => BookStatus::Released, 'current_holder_id' => null])->save();

    $this->get("/b/{$this->zbid}")->assertSee(GOOD_REVIEW);
    $this->actingAs($this->reader)->delete("/b/{$this->zbid}/review")->assertRedirect();

    expect(Review::count())->toBe(0);
});

it('el aviso de reseña publicada sale solo dentro de las reseñas', function () {
    postReview($this->reader, $this->book);

    $response = $this->actingAs($this->reader)->get("/b/{$this->zbid}")
        ->assertDontSee('data-banner', false)
        ->assertSeeText(['Reseña publicada.', 'ahora mismo']);
    seenOnce($response, 'Reseña publicada.');
});
