<?php

use App\Actions\Books\RegisterBook;
use App\Books\OpenLibrary;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/*
| Autocompletar por ISBN con Open Library (#111): opcional, desde el servidor y con caché.
| Si la obra ya está en zBooks, mandan sus datos (ADR-0017).
*/

const ISBN_SHADOW = '9788437604947';

// Estos tests son de Open Library sola: Google Books de respaldo (#328), en GoogleBooksTest
beforeEach(fn () => config(['zbooks.book_lookup' => 'open_library']));

function openLibraryResponse(array $details = []): array
{
    return ['ISBN:'.ISBN_SHADOW => ['details' => [
        'title' => 'La sombra del viento',
        'authors' => [['key' => '/authors/OL1A', 'name' => 'Carlos Ruiz Zafón']],
        'languages' => [['key' => '/languages/spa']],
        'covers' => [12345],
        ...$details,
    ]]];
}

describe('cliente de Open Library', function () {
    it('lee título, autor, idioma y portada, e identifica a zBooks con su User-Agent', function () {
        Http::fake(['openlibrary.org/*' => Http::response(openLibraryResponse())]);

        expect((new OpenLibrary)->lookup(ISBN_SHADOW))->toBe([
            'title' => 'La sombra del viento',
            'author' => 'Carlos Ruiz Zafón',
            'language' => 'es',
            'cover_url' => 'https://covers.openlibrary.org/b/id/12345-M.jpg',
        ]);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'bibkeys=ISBN%3A'.ISBN_SHADOW) && str_starts_with($r->header('User-Agent')[0], 'zBooks (+https://'));
    });

    it('junta varios autores, deja el idioma vacío si no es uno de los nuestros y sin portada da null', function () {
        Http::fake(['openlibrary.org/*' => Http::response(openLibraryResponse([
            'authors' => [['name' => 'Neil Gaiman'], ['name' => 'Terry Pratchett']],
            'languages' => [['key' => '/languages/jpn']],
            'covers' => [],
        ]))]);

        expect((new OpenLibrary)->lookup(ISBN_SHADOW))->toMatchArray(['author' => 'Neil Gaiman, Terry Pratchett', 'language' => null, 'cover_url' => null]);
    });

    it('arregla las mayúsculas de títulos y autores que vienen todo en minúsculas', function () {
        Http::fake(['openlibrary.org/*' => Http::response(openLibraryResponse([
            'title' => 'cien años de soledad',
            'authors' => [['name' => 'gabriel garcía márquez']],
        ]))]);

        expect((new OpenLibrary)->lookup(ISBN_SHADOW))->toMatchArray(['title' => 'Cien años de soledad', 'author' => 'Gabriel García Márquez']);
    });

    it('si no lo tiene, devuelve false; si no responde, null', function () {
        Http::fake(['openlibrary.org/*' => Http::sequence()->push([])->push('', 503)]);

        expect((new OpenLibrary)->lookup(ISBN_SHADOW))->toBeFalse()
            ->and((new OpenLibrary)->lookup('9780306406157'))->toBeNull();
    });

    it('guarda en caché lo que encuentra y lo que no, pero no los fallos de red', function () {
        Http::fake(['openlibrary.org/*' => Http::sequence()->push('', 503)->push(openLibraryResponse())]);
        $client = new OpenLibrary;

        expect($client->lookup(ISBN_SHADOW))->toBeNull()
            ->and($client->lookup(ISBN_SHADOW))->toBeArray()
            ->and($client->lookup(ISBN_SHADOW))->toBeArray();

        Http::assertSentCount(2);
        expect(Cache::has('openlibrary:'.ISBN_SHADOW))->toBeTrue();
    });
});

describe('«Buscar datos» al registrar', function () {
    beforeEach(fn () => $this->user = User::factory()->create());

    it('pide sesión', function () {
        $this->getJson('/books/isbn?isbn='.ISBN_SHADOW)->assertUnauthorized();
    });

    it('con un ISBN que no es válido, lo dice', function () {
        $this->actingAs($this->user)->getJson('/books/isbn?isbn=123')
            ->assertUnprocessable()
            ->assertJson(['status' => 'invalid']);
    });

    it('si la obra ya está en zBooks, mandan sus datos y no se pregunta a Open Library', function () {
        Http::fake();
        Work::factory()->create(['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón']);

        $this->actingAs($this->user)->getJson('/books/isbn?isbn=84-376-0494-X')
            ->assertOk()
            ->assertJson(['status' => 'zbooks', 'work' => ['title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón']]);

        Http::assertNothingSent();
    });

    it('si no, rellena desde Open Library', function () {
        Http::fake(['openlibrary.org/*' => Http::response(openLibraryResponse())]);

        $this->actingAs($this->user)->getJson('/books/isbn?isbn='.ISBN_SHADOW)
            ->assertOk()
            ->assertJson(['status' => 'found', 'work' => ['title' => 'La sombra del viento', 'language' => 'es']]);
    });

    it('dice si Open Library no lo tiene o no responde', function (mixed $response, int $code, string $status) {
        Http::fake(['openlibrary.org/*' => Http::response($response, $code)]);

        $this->actingAs($this->user)->getJson('/books/isbn?isbn='.ISBN_SHADOW)->assertOk()->assertJson(['status' => $status]);
    })->with([
        'no lo tiene' => [[], 200, 'not_found'],
        'no responde' => ['', 503, 'unavailable'],
    ]);

    it('el formulario tiene el botón «Buscar datos»', function () {
        $this->actingAs($this->user)->get('/books/new')->assertSeeText('Buscar datos')->assertSee(route('books.isbn'), false);
    });
});

describe('registrar con ISBN', function () {
    beforeEach(fn () => $this->user = User::factory()->create());

    it('una obra nueva guarda la portada de Open Library', function () {
        Http::fake(['openlibrary.org/*' => Http::response(openLibraryResponse())]);

        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón']);

        expect(Work::sole()->cover_url)->toBe('https://covers.openlibrary.org/b/id/12345-M.jpg');
    });

    it('si Open Library lo tiene, sus datos mandan sobre lo escrito (ADR-0017)', function () {
        Http::fake(['openlibrary.org/*' => Http::response(openLibraryResponse(['languages' => []]))]);

        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_SHADOW, 'title' => 'Otro título', 'author' => 'Otra persona', 'language' => 'ca']);

        expect(Work::sole()->only(['title', 'author', 'language']))->toBe(['title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón', 'language' => 'ca']);
    })->group('critico');

    it('pregunta a Open Library antes de la transacción, nunca dentro (#309)', function () {
        // LazilyRefreshDatabase envuelve el test en una transacción: se compara con ese nivel
        $outside = DB::transactionLevel();
        $levelInCall = null;
        Http::fake(function () use (&$levelInCall) {
            $levelInCall = DB::transactionLevel();

            return Http::response(openLibraryResponse());
        });

        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón'])->assertSessionHasNoErrors();

        expect($levelInCall)->toBe($outside)->and(Work::sole()->cover_url)->not->toBeNull();
    })->group('critico');

    it('si la obra aparece mientras se pregunta a Open Library, se reutiliza (#309)', function () {
        // Cubre que la obra se busca otra vez dentro de la transacción. El choque exacto en el
        // INSERT (createOrFirst atrapa el índice único) pide otra conexión que confirme a la vez,
        // y ese caso lo garantiza Laravel, no este test.
        Http::fake(function () {
            Work::factory()->create(['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón']);

            return Http::response(openLibraryResponse());
        });

        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón'])->assertSessionHasNoErrors();

        expect(Work::count())->toBe(1)->and(Book::sole()->work_id)->toBe(Work::sole()->id);
    });

    it('quien ya llegó al tope diario no espera a Open Library (#309)', function () {
        Http::fake();
        Book::factory()->count(RegisterBook::dailyLimit())->create(['registered_by' => $this->user->id]);

        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón'])
            ->assertSessionHasErrors('daily_limit');

        Http::assertNothingSent();
    });

    it('si la obra ya está en zBooks, registrar no pregunta a Open Library (#309)', function () {
        Http::fake();
        Work::factory()->create(['isbn' => ISBN_SHADOW]);

        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón'])->assertSessionHasNoErrors();

        Http::assertNothingSent();
        expect(Work::count())->toBe(1);
    });

    it('si Open Library no responde, se registra igual, sin portada', function () {
        Http::fake(['openlibrary.org/*' => Http::response('', 503)]);

        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_SHADOW, 'title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón'])->assertSessionHasNoErrors();

        expect(Book::count())->toBe(1)->and(Work::sole()->cover_url)->toBeNull();
    })->group('critico');

    it('la ficha y Mis libros enseñan la portada; sin portada, la tapa de tela', function () {
        $withCover = Book::factory()->for(Work::factory()->state(['title' => 'Con portada', 'cover_url' => 'https://covers.openlibrary.org/b/id/1-M.jpg']))->create(['current_holder_id' => $this->user->id]);
        Book::factory()->for(Work::factory()->state(['title' => 'Sin portada']))->create(['current_holder_id' => $this->user->id]);

        $this->get('/b/'.$withCover->code()->formatted())->assertSee('src="https://covers.openlibrary.org/b/id/1-M.jpg"', false)->assertSee('referrerpolicy="no-referrer"', false);
        $this->actingAs($this->user)->get('/books')->assertSee('https://covers.openlibrary.org/b/id/1-M.jpg', false)->assertSee('bg-cloth', false);
    });
});
