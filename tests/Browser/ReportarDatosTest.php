<?php

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\DetailsReport;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\Vite;

/*
| Reportar un error en los datos (#291, H2): el formulario se abre ahí mismo con Alpine,
| así que se comprueba en Chromium que se abre, se envía y vuelve con el aviso.
*/

pest()->group('navegador');

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
});

it('abre el formulario, envía el error y la ficha da las gracias', function () {
    $book = Book::factory()->for(Work::factory()->state(['title' => 'Platero y yo', 'author' => 'Juan Ramon Jimenez']))
        ->create(['current_holder_id' => null, 'status' => BookStatus::Released]);
    $this->actingAs(User::factory()->create());

    visit(route('books.public.show', $book->public_id))
        ->assertDontSee('¿Qué está mal?')
        ->click('Reportar un error')
        ->assertSee('Motivo: datos erróneos (título, autor o idioma).')
        ->type('details', 'El autor lleva tildes: Juan Ramón Jiménez.')
        ->press('Enviar reporte')
        ->assertSee('Gracias: lo revisará un moderador.')
        ->assertSee('Lo has reportado');

    expect(DetailsReport::sole()->body)->toBe('El autor lleva tildes: Juan Ramón Jiménez.');
});
