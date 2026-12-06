<?php

use App\Books\BookLookup;
use App\Books\FallbackBookLookup;
use App\Books\GoogleBooks;
use App\Books\OpenLibrary;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use App\Providers\AdapterServiceProvider;
use Illuminate\Support\Facades\Http;

/*
| Datos de un libro por ISBN con respaldo (#328, ADR-0025): BookLookup es un contrato.
| Por defecto, Open Library y, si no tiene el libro, Google Books (sin clave, o con
| GOOGLE_BOOKS_KEY si se configura).
*/

const ISBN_PLATERO = '9788420674186';

function googleBooksResponse(array $volume = []): array
{
    return ['totalItems' => 1, 'items' => [['volumeInfo' => [
        'title' => 'Platero y yo',
        'authors' => ['Juan Ramón Jiménez'],
        'language' => 'es',
        'industryIdentifiers' => [['type' => 'ISBN_10', 'identifier' => '8420674184'], ['type' => 'ISBN_13', 'identifier' => ISBN_PLATERO]],
        'imageLinks' => ['thumbnail' => 'http://books.google.com/books/content?id=abc&printsec=frontcover&img=1&zoom=1'],
        ...$volume,
    ]]]];
}

describe('cliente de Google Books', function () {
    it('lee título, autor, idioma y portada (en https), sin clave', function () {
        Http::fake(['www.googleapis.com/*' => Http::response(googleBooksResponse())]);

        expect((new GoogleBooks)->lookup(ISBN_PLATERO))->toBe([
            'title' => 'Platero y yo',
            'author' => 'Juan Ramón Jiménez',
            'language' => 'es',
            'cover_url' => 'https://books.google.com/books/content?id=abc&printsec=frontcover&img=1&zoom=1',
        ]);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'q=isbn%3A'.ISBN_PLATERO) && ! str_contains($r->url(), 'key='));
    });

    it('solo vale un resultado con ese ISBN: otra edición u otro libro es «no lo tiene»', function () {
        Http::fake(['www.googleapis.com/*' => Http::response(googleBooksResponse([
            'title' => 'Platero y yo (edición escolar)',
            'industryIdentifiers' => [['type' => 'ISBN_13', 'identifier' => '9780306406157']],
        ]))]);

        expect((new GoogleBooks)->lookup(ISBN_PLATERO))->toBeFalse();
    });

    it('con GOOGLE_BOOKS_KEY, la manda', function () {
        config(['zbooks.google_books.key' => 'clave-de-prueba']);
        Http::fake(['www.googleapis.com/*' => Http::response(googleBooksResponse())]);

        (new GoogleBooks)->lookup(ISBN_PLATERO);

        Http::assertSent(fn ($r) => str_contains($r->url(), 'key=clave-de-prueba'));
    });

    it('junta varios autores, deja el idioma vacío si no es uno de los nuestros y sin portada da null', function () {
        Http::fake(['www.googleapis.com/*' => Http::response(googleBooksResponse([
            'authors' => ['Neil Gaiman', 'Terry Pratchett'], 'language' => 'ja', 'imageLinks' => null,
        ]))]);

        expect((new GoogleBooks)->lookup(ISBN_PLATERO))->toMatchArray(['author' => 'Neil Gaiman, Terry Pratchett', 'language' => null, 'cover_url' => null]);
    });

    it('si no lo tiene, devuelve false; si no responde o pasa del límite, null', function () {
        Http::fake(['www.googleapis.com/*' => Http::sequence()->push(['totalItems' => 0])->push('', 429)]);

        expect((new GoogleBooks)->lookup(ISBN_PLATERO))->toBeFalse()
            ->and((new GoogleBooks)->lookup('9780306406157'))->toBeNull();
    });

    it('guarda en caché lo que encuentra, pero no los fallos', function () {
        Http::fake(['www.googleapis.com/*' => Http::sequence()->push('', 503)->push(googleBooksResponse())]);

        expect((new GoogleBooks)->lookup(ISBN_PLATERO))->toBeNull()
            ->and((new GoogleBooks)->lookup(ISBN_PLATERO))->toBeArray()
            ->and((new GoogleBooks)->lookup(ISBN_PLATERO))->toBeArray();

        Http::assertSentCount(2);
    });
});

describe('uno y, si no lo tiene, otro', function () {
    /** Un BookLookup que siempre responde lo mismo */
    function fixedLookup(array|false|null $answer): BookLookup
    {
        return new class($answer) implements BookLookup
        {
            public int $calls = 0;

            public function __construct(private array|false|null $answer) {}

            public function lookup(string $isbn13): array|false|null
            {
                $this->calls++;

                return $this->answer;
            }
        };
    }

    it('si el primero lo tiene, no pregunta al segundo', function () {
        $second = fixedLookup(['title' => 'Otro']);

        expect((new FallbackBookLookup(fixedLookup(['title' => 'Uno']), $second))->lookup(ISBN_PLATERO))->toBe(['title' => 'Uno'])
            ->and($second->calls)->toBe(0);
    });

    it('si el primero no lo tiene o no responde, responde el segundo', function (?false $first) {
        expect((new FallbackBookLookup(fixedLookup($first), fixedLookup(['title' => 'Dos'])))->lookup(ISBN_PLATERO))->toBe(['title' => 'Dos']);
    })->with(['no lo tiene' => false, 'no responde' => null]);

    it('ninguno lo tiene: false; alguno no responde: null', function (?false $first, ?false $second, ?false $expected) {
        expect((new FallbackBookLookup(fixedLookup($first), fixedLookup($second)))->lookup(ISBN_PLATERO))->toBe($expected);
    })->with([
        'los dos, no' => [false, false, false],
        'el primero no responde' => [null, false, null],
        'el segundo no responde' => [false, null, null],
    ]);
});

describe('en el contenedor', function () {
    it('por defecto, Open Library y Google Books de respaldo', function () {
        expect(app(BookLookup::class))->toEqual(new FallbackBookLookup(new OpenLibrary, new GoogleBooks));
    });

    it('con uno solo, ese', function () {
        config(['zbooks.book_lookup' => 'google_books']);

        expect(app(BookLookup::class))->toBeInstanceOf(GoogleBooks::class);
    });

    it('un proveedor que no existe falla al arrancar, con su nombre', function () {
        config(['zbooks.book_lookup' => 'open_library,inventado']);

        (new AdapterServiceProvider(app()))->boot();
    })->throws(InvalidArgumentException::class, 'inventado');
});

describe('al registrar', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        Http::fake([
            'openlibrary.org/*' => Http::response([]),
            'www.googleapis.com/*' => Http::response(googleBooksResponse()),
        ]);
    });

    it('un ISBN que Open Library no tiene, pero Google Books sí, rellena «Buscar datos»', function () {
        $this->actingAs($this->user)->getJson('/books/isbn?isbn='.ISBN_PLATERO)
            ->assertOk()
            ->assertJson(['status' => 'found', 'work' => ['title' => 'Platero y yo', 'author' => 'Juan Ramón Jiménez', 'language' => 'es']]);
    });

    it('y registrarlo guarda los datos de Google Books', function () {
        $this->actingAs($this->user)->post('/books', ['isbn' => ISBN_PLATERO, 'title' => 'platero', 'author' => 'jrj'])->assertSessionHasNoErrors();

        expect(Book::sole()->work->only(['title', 'author', 'isbn']))->toBe(['title' => 'Platero y yo', 'author' => 'Juan Ramón Jiménez', 'isbn' => ISBN_PLATERO])
            ->and(Work::sole()->cover_url)->toStartWith('https://books.google.com/');
    })->group('critico');
});
