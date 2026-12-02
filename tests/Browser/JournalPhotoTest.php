<?php

use App\Enums\BookStatus;
use App\Images\PhotoUpload;
use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;

/*
| Fotos en el navegador (#217): la miniatura se abre ampliada en un <dialog> con el enlace
| para verla en una pestaña nueva, y en la captura el campo cambia con lo que se elige.
*/

pest()->group('navegador');

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
    Storage::fake(PhotoUpload::DISK);
});

it('la miniatura abre la foto ampliada, con el enlace a una pestaña nueva, y Esc la cierra', function () {
    $marta = User::factory()->create();
    $book = Book::factory()->create(['registered_by' => $marta->id, 'current_holder_id' => $marta->id]);
    ob_start();
    imagewebp(imagecreatetruecolor(800, 600));
    Storage::disk(PhotoUpload::DISK)->put('reviews/foto.webp', (string) ob_get_clean());
    $book->reviews()->create(['user_id' => $marta->id, 'rating' => 5, 'body' => 'Lo encontré en un banco del parque y no pude parar.', 'photo' => 'reviews/foto.webp']);

    $page = visit(route('books.public.show', $book->public_id))
        ->assertMissing('[data-photo-dialog]')
        ->click('button[aria-label^="Ver la foto ampliada"]')
        ->assertVisible('[data-photo-dialog]')
        ->assertAttribute('[data-photo-dialog] a', 'target', '_blank');

    $page->keys('[data-photo-dialog]', 'Escape')
        ->assertMissing('[data-photo-dialog]');
});

it('al capturar, el título sigue a lo que hace con él y el aviso sale si no marca el punto', function () {
    $book = Book::factory()->create(['status' => BookStatus::Released, 'current_holder_id' => null]);
    $this->actingAs(User::factory()->create());

    $page = visit('/b/'.$book->code()->formatted().'/catch')
        ->assertSee('Enseña dónde lo encontraste')
        ->assertVisible('[data-photo-notice]');

    $page->click('input[name=found][value=point]')
        ->assertMissing('[data-photo-notice]');

    $page->click('input[name=outcome][value=left]')
        ->assertSee('Enseña dónde lo has dejado')
        ->assertMissing('[data-photo-notice]');
});
