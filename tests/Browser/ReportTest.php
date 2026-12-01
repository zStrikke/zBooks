<?php

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Vite;

/*
| Reportar en el navegador (#223): «Reportar» abre el formulario con el motivo ahí
| mismo (Alpine); al enviarlo vuelve a la reseña con el aviso y «Retirar».
*/

pest()->group('navegador');

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
});

it('reporta una reseña desde la ficha pública eligiendo el motivo', function () {
    $book = Book::factory()->create();
    $review = Review::factory()->for($book)->create(['body' => 'Bonito, pero se me hizo largo. La letra es muy pequeña.']);
    $this->actingAs(User::factory()->create());

    $page = visit(route('books.public.show', $book->public_id))
        ->assertDontSee('Reportar esta reseña')
        ->click("#review-{$review->id} button[aria-controls]")
        ->assertSee('Reportar esta reseña')
        ->click("#review-{$review->id} input[value=personal_data]")
        ->click("#report-review-{$review->id} button[type=submit]");

    $page->assertSee('Gracias: si lo reportan más personas, lo revisará un moderador.')
        ->assertSee('Lo has reportado');
    expect($review->reports()->sole()->reason->value)->toBe('personal_data');
});
