<?php

use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\Vite;

/*
| Reseñar en el navegador (#221): las estrellas son radios pintados solo con CSS
| (.star-rating), así que se comprueba en Chromium que se eligen y se envían.
*/

pest()->group('navegador');

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
});

it('elige la valoración con las estrellas y publica la reseña', function () {
    $marta = User::factory()->create();
    $book = Book::factory()->for(Work::factory()->state(['title' => 'La sombra del viento']))
        ->create(['registered_by' => $marta->id, 'current_holder_id' => $marta->id]);
    $this->actingAs($marta);

    $page = visit('/b/'.$book->code()->formatted())
        ->click('.star-rating label:nth-child(4)')
        ->type('body', 'Lo encontré con una esquina mojada, pero me atrapó desde la primera página.')
        ->press('Publicar reseña');

    $page->assertSee('Reseña publicada.')
        ->assertSee('Lo encontré con una esquina mojada')
        ->assertPresent('[aria-label="4 de 5"]');

    expect($book->reviews()->sole()->rating)->toBe(4);
});

it('con una valoración elegida, al pasar el ratón se ven solo las estrellas hasta la señalada', function () {
    $marta = User::factory()->create();
    $book = Book::factory()->create(['registered_by' => $marta->id, 'current_holder_id' => $marta->id]);
    $this->actingAs($marta);

    $page = visit('/b/'.$book->code()->formatted())
        ->click('.star-rating label:nth-child(4)')
        ->hover('.star-rating label:nth-child(2)');

    $fill = fn (int $star): string => $page->script(
        "getComputedStyle(document.querySelector('.star-rating label:nth-child({$star}) path')).fill"
    );

    expect($fill(2))->toBe('rgb(240, 207, 115)')
        ->and($fill(4))->toBe('none');
});

it('borrar pide confirmación en la propia reseña y avisa de que es definitivo', function () {
    $marta = User::factory()->create();
    $book = Book::factory()->create(['registered_by' => $marta->id, 'current_holder_id' => $marta->id]);
    $book->reviews()->create(['user_id' => $marta->id, 'rating' => 4, 'body' => 'Lo encontré con una esquina mojada, pero me atrapó desde la primera página.']);
    $this->actingAs($marta);

    // Un toque en «Borrar» solo enseña el aviso; «Cancelar» lo deja como estaba
    $page = visit('/b/'.$book->code()->formatted())
        ->assertDontSee('No podrás volver a reseñar este ejemplar.')
        ->click('Borrar')
        ->assertSee('No podrás volver a reseñar este ejemplar.')
        ->click('Cancelar')
        ->assertDontSee('No podrás volver a reseñar este ejemplar.');
    expect($book->reviews()->count())->toBe(1);

    $page->click('Borrar')
        ->click('[data-confirm-delete]')
        ->assertSee('Reseña borrada por el usuario');
    expect($book->reviews()->count())->toBe(0);
});
