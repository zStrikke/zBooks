<?php

use App\Actions\Books\ReviewBook;
use App\Models\User;
use Illuminate\Support\Facades\Vite;

/*
| «Me ha servido» (#271): el botón Livewire cambia sin recargar la página.
*/

pest()->group('navegador');

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
});

it('marca «Me ha servido» y lo quita sin recargar', function () {
    $lucia = User::factory()->create();
    $book = newBook($lucia);
    app(ReviewBook::class)->review($lucia, $book, ['rating' => 5, 'body' => 'Se lee en dos órdenes.']);
    $this->actingAs(User::factory()->create());

    $page = visit(route('books.public.show', $book->public_id))
        ->assertSee('Me ha servido · 0')
        ->click('button[aria-pressed="false"]');

    $page->assertSee('Te ha servido · 1')
        ->assertAttribute('button[aria-pressed]', 'aria-pressed', 'true')
        ->click('button[aria-pressed="true"]')
        ->assertSee('Me ha servido · 0');

    expect($book->reviews()->sole()->likes()->count())->toBe(0);
});
