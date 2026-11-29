<?php

use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;

/*
| Mis libros y ficha del ejemplar (#109): la lista de lo que tengo y la ficha pública
*/

beforeEach(function () {
    $this->user = User::factory()->create(['username' => 'lectora_secreta']);
});

/** Un libro de $user con su entrada «registrado» en el diario, como lo deja RegisterBook */
function bookOf(User $user, array $workAttributes = [], array $bookAttributes = []): Book
{
    $book = Book::factory()
        ->for(Work::factory()->state($workAttributes))
        ->create(['registered_by' => $user->id, 'current_holder_id' => $user->id, ...$bookAttributes]);
    $book->journalEntries()->create(['user_id' => $user->id, 'type' => JournalEntryType::Registered]);

    return $book;
}

describe('Mis libros', function () {
    it('pide iniciar sesión y el email verificado', function () {
        $this->get('/books')->assertRedirect('/login');
        $this->actingAs(User::factory()->unverified()->create())->get('/books')->assertRedirect(route('verification.notice'));
    })->group('critico');

    it('lista solo mis libros, del más reciente al más antiguo', function () {
        bookOf($this->user, ['title' => 'Rayuela']);
        bookOf($this->user, ['title' => 'La sombra del viento']);
        bookOf(User::factory()->create(), ['title' => 'Libro de otra persona']);

        $this->actingAs($this->user)->get('/books')
            ->assertOk()
            ->assertSeeText('2 ejemplares en tu estantería')
            ->assertSeeInOrder(['La sombra del viento', 'Rayuela'])
            ->assertDontSeeText('Libro de otra persona');
    })->group('critico');

    it('enseña título, autor, ZBID y estado, y enlaza a la ficha', function () {
        $book = bookOf($this->user, ['title' => 'Rayuela', 'author' => 'Julio Cortázar']);

        $this->actingAs($this->user)->get('/books')
            ->assertSeeText(['Rayuela', 'Julio Cortázar', $book->code()->formatted(), 'En tu estantería'])
            ->assertSee(route('books.show', $book->code()->formatted()), false);
    });

    it('vacía, invita a registrar el primero', function () {
        $this->actingAs($this->user)->get('/books')
            ->assertSeeText(['Tu estantería está vacía', 'Registrar mi primer libro'])
            ->assertSee(route('books.create'), false);
    });

    it('el menú de usuario enlaza a Mis libros', function () {
        $this->actingAs($this->user)->get('/')->assertSee(route('books.index'), false);
    });

    it('el perfil cuenta los libros registrados', function () {
        bookOf($this->user);
        bookOf($this->user);

        $this->actingAs($this->user)->get('/u/lectora_secreta')->assertSeeInOrder(['2', 'registrados']);
    });
});

describe('ficha pública', function () {
    beforeEach(function () {
        $this->book = bookOf($this->user, ['title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón'], ['note' => 'Que llegue lejos.']);
        $this->url = '/b/'.$this->book->code()->formatted();
    });

    it('la ve cualquiera, sin sesión: título, autor, estado, nota y diario', function () {
        $this->get($this->url)
            ->assertOk()
            ->assertSeeText(['La sombra del viento', 'Carlos Ruiz Zafón', 'En la estantería de un usuario', '«Que llegue lejos.»', 'Diario del ejemplar', 'Registrado', 'Un usuario', '¿Lo tienes en la mano?']);
    });

    it('nunca dice quién lo registró ni quién lo tiene', function () {
        $this->get($this->url)
            ->assertDontSee('lectora_secreta')
            ->assertDontSee($this->user->email)
            ->assertDontSee(route('profile.show', 'lectora_secreta'), false)
            ->assertDontSeeText(['En tu estantería', 'Tú']);
    })->group('critico');

    it('tampoco a otro miembro con sesión', function () {
        $this->actingAs(User::factory()->create())->get($this->url)
            ->assertDontSee('lectora_secreta')
            ->assertDontSeeText(['Su etiqueta', 'Corregir datos', 'Mis libros ›']);
    })->group('critico');

    it('el poseedor ve además la etiqueta, el ZBID y que lo registró él', function () {
        $this->actingAs($this->user)->get($this->url)
            ->assertSeeText(['Su etiqueta', 'Imprimir etiqueta (PDF)', 'Corregir datos', 'En tu estantería', 'Tú'])
            ->assertSee('Vista previa de la etiqueta con el ZBID '.$this->book->code()->formatted(), false)
            ->assertDontSeeText('¿Lo tienes en la mano?');
    });

    it('un libro borrado no tiene ficha', function () {
        $this->book->delete();

        $this->get($this->url)->assertNotFound();
    });
});

describe('buscador de ZBID', function () {
    it('si el libro existe, lleva a su ficha', function () {
        $book = bookOf($this->user);

        $this->get(route('zbid.search', ['code' => strtolower($book->zbid)]))
            ->assertRedirect(route('books.show', $book->code()->formatted()));
    });

    it('si no existe, lo dice', function () {
        $this->get(route('zbid.search', ['code' => '0000-0000']))
            ->assertOk()
            ->assertSeeText(['0000-0000', 'No hay ningún libro con ese código']);
    });

    it('limita los intentos: los ZBID no se pueden ir probando', function () {
        foreach (range(1, Book::SEARCH_ATTEMPTS_PER_MINUTE) as $_) {
            $this->get(route('zbid.search', ['code' => '0000-0000']))->assertOk();
        }

        $this->get(route('zbid.search', ['code' => '0000-0000']))->assertTooManyRequests();
    })->group('critico');
});
