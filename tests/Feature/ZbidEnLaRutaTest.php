<?php

use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;

/*
| El ZBID en la ruta (#195): un solo sitio lo busca (el route binding) y otro lleva
| la ficha y su viaje a la forma con guion (CanonicalZbid). Lo demás no redirige.
*/

beforeEach(function () {
    $this->ana = User::factory()->create();
    $this->book = Book::factory()->for(Work::factory())
        ->create(['registered_by' => $this->ana->id, 'current_holder_id' => $this->ana->id]);
    $this->book->journalEntries()->create(['user_id' => $this->ana->id, 'type' => JournalEntryType::Registered]);
    $this->typed = strtolower($this->book->zbid);
    $this->zbid = $this->book->code()->formatted();
});

it('acepta el código escrito como sea en cualquier ruta del ejemplar', function () {
    $this->actingAs($this->ana)->get("/b/{$this->typed}/edit")->assertOk();
    $this->actingAs($this->ana)->get("/b/{$this->typed}/label")->assertOk();
});

it('un ZBID que no existe da 404', function (string $path) {
    $this->actingAs($this->ana)->get(str_replace('{zbid}', '0000-0000', $path))->assertNotFound();
})->with(['/b/{zbid}', '/b/{zbid}/journey', '/b/{zbid}/edit', '/b/{zbid}/catch', '/c/{zbid}']);

it('la ficha y su viaje llevan (301) a la forma con guion', function (string $route) {
    $this->get(route($route, $this->typed))
        ->assertStatus(301)
        ->assertRedirect(route($route, $this->zbid));
})->with(['books.show', 'books.journey'])->group('critico');

it('las demás páginas no redirigen: se quedan con lo escrito', function () {
    $this->get("/b/{$this->typed}/catch")->assertOk();
});

it('un ejemplar borrado da 404, también desde el QR', function () {
    $this->book->delete();

    $this->get(route('books.show', $this->zbid))->assertNotFound();
    $this->get('/c/'.$this->book->zbid)->assertNotFound();
});
