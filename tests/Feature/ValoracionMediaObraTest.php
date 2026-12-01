<?php

use App\Models\Book;
use App\Models\Review;
use App\Models\Work;
use Illuminate\Support\Facades\DB;

/*
| Valoración media de la obra en la ficha del ejemplar (#222): suma las reseñas
| de todos sus ejemplares, con un decimal. Las borradas no cuentan.
*/

beforeEach(function () {
    $this->work = Work::factory()->create();
    $this->book = Book::factory()->for($this->work)->create();
    $this->zbid = $this->book->code()->formatted();
});

function reviewsOf(Book $book, int ...$ratings): void
{
    foreach ($ratings as $rating) {
        Review::factory()->for($book)->create(['rating' => $rating]);
    }
}

it('enseña la media de todos los ejemplares de la obra, con un decimal, y cuántas reseñas suma', function () {
    reviewsOf($this->book, 4);
    reviewsOf(Book::factory()->for($this->work)->create(), 5, 4, 4);
    reviewsOf(Book::factory()->for($this->work)->create(), 5, 4, 4);

    // 30 / 7 = 4,28…; el lector de pantalla oye la misma media que se ve
    $this->get("/b/{$this->zbid}")
        ->assertOk()
        ->assertSee('4,3')
        ->assertSee('aria-label="4,3 de 5"', false)
        ->assertSee('7 reseñas de esta obra, en 3 ejemplares');
});

it('no cuentan las reseñas de un ejemplar borrado: ese ejemplar ya no existe', function () {
    reviewsOf($this->book, 4);
    $gone = Book::factory()->for($this->work)->create();
    reviewsOf($gone, 1);
    $gone->delete();

    $this->get("/b/{$this->zbid}")->assertSee('1 reseña de esta obra, en 1 ejemplar');
});

it('la pestaña «Viaje» no calcula la media ni carga las reseñas', function () {
    reviewsOf($this->book, 4);
    DB::enableQueryLog();

    $this->get("/b/{$this->zbid}/journey")->assertOk();

    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'reviews')))->toBeEmpty();
});

it('una media redonda también lleva su decimal, y en singular si solo hay una', function () {
    reviewsOf($this->book, 4);

    $this->get("/b/{$this->zbid}")
        ->assertSee('4,0')
        ->assertSee('1 reseña de esta obra, en 1 ejemplar');
});

it('no cuentan las reseñas borradas ni las de otras obras', function () {
    reviewsOf($this->book, 4);
    Review::factory()->for(Book::factory()->for($this->work))->create(['rating' => 1])->delete();
    reviewsOf(Book::factory()->create(), 1);

    $this->get("/b/{$this->zbid}")
        ->assertSee('4,0')
        ->assertSee('1 reseña de esta obra, en 1 ejemplar');
});

it('sin reseñas, la ficha lo dice sin enseñar una media', function () {
    Review::factory()->for($this->book)->create(['rating' => 3])->delete();

    $this->get("/b/{$this->zbid}")
        ->assertSee('Aún no hay reseñas de esta obra.')
        ->assertDontSee('reseñas de esta obra, en')
        ->assertDontSee('de esta obra, en 1 ejemplar');
});

it('si la obra tiene reseñas pero este ejemplar no, lo dice', function () {
    reviewsOf(Book::factory()->for($this->work)->create(), 5);

    $this->get("/b/{$this->zbid}")
        ->assertSee('5,0')
        ->assertSee('Este ejemplar aún no tiene reseñas.');
});
