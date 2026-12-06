<?php

use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\Storage;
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
        ->click('[data-cancel-delete]')
        ->assertDontSee('No podrás volver a reseñar este ejemplar.');
    expect($book->reviews()->count())->toBe(1);

    $page->click('Borrar')
        ->click('[data-confirm-delete]')
        ->assertSee('Reseña borrada por el usuario');
    expect($book->reviews()->count())->toBe(0);
});

/** Una foto JPEG de prueba en un fichero temporal */
function reviewPhotoFile(): string
{
    $path = sys_get_temp_dir().'/resena-'.uniqid().'.jpg';
    imagejpeg(imagecreatetruecolor(800, 600), $path);

    return $path;
}

it('al elegir la foto la previsualiza, y «Quitar foto» la descarta (#226)', function () {
    $marta = User::factory()->create();
    $book = Book::factory()->create(['registered_by' => $marta->id, 'current_holder_id' => $marta->id]);
    $this->actingAs($marta);

    $page = visit('/b/'.$book->code()->formatted())
        ->assertMissing('[data-photo-preview]')
        ->attach('photo', reviewPhotoFile())
        ->assertVisible('[data-photo-preview]');

    expect($page->script("document.querySelector('[data-photo-preview]').src"))->toStartWith('blob:');

    $page->press('Quitar foto')
        ->assertMissing('[data-photo-preview]');

    expect($page->script("document.querySelector('#review-photo').files.length"))->toBe(0);
});

it('publica la reseña con la foto y la ficha enseña la miniatura (#226)', function () {
    Storage::fake('local');
    $marta = User::factory()->create();
    $book = Book::factory()->create(['registered_by' => $marta->id, 'current_holder_id' => $marta->id]);
    $this->actingAs($marta);

    visit('/b/'.$book->code()->formatted())
        ->click('.star-rating label:nth-child(5)')
        ->type('body', 'Lo encontré en un banco del parque y no pude parar de leerlo.')
        ->attach('photo', reviewPhotoFile())
        ->press('Publicar reseña')
        ->assertSee('Reseña publicada.')
        ->assertVisible('button[aria-label^="Ver la foto ampliada"] img');

    expect($book->reviews()->sole()->photo)->toStartWith('reviews/');
});

it('al corregir, «Quitar foto» se puede deshacer y solo la quita al guardar (#249)', function () {
    Storage::fake('local');
    Storage::disk('local')->put('reviews/actual.webp', (string) file_get_contents(reviewPhotoFile()));
    $marta = User::factory()->create();
    $book = Book::factory()->create(['registered_by' => $marta->id, 'current_holder_id' => $marta->id]);
    $book->reviews()->create(['user_id' => $marta->id, 'rating' => 4, 'photo' => 'reviews/actual.webp',
        'body' => 'Lo encontré con una esquina mojada, pero me atrapó desde la primera página.']);
    $this->actingAs($marta);

    $page = visit('/b/'.$book->code()->formatted().'/review/edit')
        ->assertVisible('[data-photo-current]')
        ->assertMissing('[data-photo-removed]')
        ->press('Quitar foto')
        ->assertMissing('[data-photo-current]')
        ->assertSee('La foto se quitará al guardar los cambios.')
        ->assertSee('Añadir una foto')
        ->press('Deshacer')
        ->assertVisible('[data-photo-current]')
        ->assertSee('Cambiar foto');
    expect($book->reviews()->sole()->photo)->toBe('reviews/actual.webp');

    $page->press('Quitar foto')
        ->press('Guardar cambios')
        ->assertSee('Reseña corregida.');

    expect($book->reviews()->sole()->photo)->toBeNull();
    Storage::disk('local')->assertMissing('reviews/actual.webp');
});
