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

    it('si el primero lo tiene completo, no pregunta al segundo', function () {
        $second = fixedLookup(['title' => 'Otro']);
        $complete = ['title' => 'Uno', 'author' => 'Una', 'language' => 'es', 'cover_url' => 'https://ol/c.jpg'];

        expect((new FallbackBookLookup(fixedLookup($complete), $second))->lookup(ISBN_PLATERO))->toBe($complete)
            ->and($second->calls)->toBe(0);
    });

    it('si al primero le falta la portada o el idioma, los rellena el segundo; el título y el autor, del primero (#338)', function () {
        $first = ['title' => 'Platero y yo', 'author' => 'Juan Ramón Jiménez', 'language' => null, 'cover_url' => null];
        $second = ['title' => 'Platero y Yo (Edición)', 'author' => 'J. R. Jiménez', 'language' => 'es', 'cover_url' => 'https://books.google.com/c.jpg'];

        expect((new FallbackBookLookup(fixedLookup($first), fixedLookup($second)))->lookup(ISBN_PLATERO))
            ->toBe(['title' => 'Platero y yo', 'author' => 'Juan Ramón Jiménez', 'language' => 'es', 'cover_url' => 'https://books.google.com/c.jpg']);
    });

    it('si el segundo no tiene con qué rellenar (no lo tiene, no responde o también le falta), se queda lo del primero (#338)', function (array|false|null $second) {
        $first = ['title' => 'Uno', 'author' => 'Una', 'language' => 'es', 'cover_url' => null];

        expect((new FallbackBookLookup(fixedLookup($first), fixedLookup($second)))->lookup(ISBN_PLATERO))->toBe($first);
    })->with([
        'no lo tiene' => [false],
        'no responde' => [null],
        'tampoco tiene portada' => [['title' => 'Dos', 'author' => 'Otra', 'language' => 'ca', 'cover_url' => null]],
    ]);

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

describe('al registrar con huecos en Open Library (#338)', function () {
    function openLibraryWithGaps(array $details = []): array
    {
        return ['ISBN:'.ISBN_PLATERO => ['details' => [
            'title' => 'Platero y yo', 'authors' => [['name' => 'Juan Ramón Jiménez']], 'languages' => [['key' => '/languages/spa']], 'covers' => [], ...$details,
        ]]];
    }

    it('se guarda la portada de Google Books, con el título de Open Library', function () {
        Http::fake([
            'openlibrary.org/*' => Http::response(openLibraryWithGaps()),
            'www.googleapis.com/*' => Http::response(googleBooksResponse(['title' => 'Platero y yo: elegía andaluza'])),
        ]);

        $this->actingAs(User::factory()->create())->post('/books', ['isbn' => ISBN_PLATERO, 'title' => 'x', 'author' => 'y'])->assertSessionHasNoErrors();

        expect(Work::sole()->only(['title', 'cover_url']))->toBe(['title' => 'Platero y yo', 'cover_url' => 'https://books.google.com/books/content?id=abc&printsec=frontcover&img=1&zoom=1']);
    });

    it('sin idioma en Open Library, manda el de Google Books, que «Buscar datos» ya enseña bloqueado (ADR-0017)', function () {
        Http::fake([
            'openlibrary.org/*' => Http::response(openLibraryWithGaps(['languages' => []])),
            'www.googleapis.com/*' => Http::response(googleBooksResponse(['language' => 'ca'])),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/books/isbn?isbn='.ISBN_PLATERO)->assertJsonPath('work.language', 'ca');
        $this->actingAs($user)->post('/books', ['isbn' => ISBN_PLATERO, 'title' => 'x', 'author' => 'y', 'language' => 'es'])->assertSessionHasNoErrors();

        expect(Work::sole()->language)->toBe('ca');
    });

    it('si Google Books no responde al rellenar, se registra con lo de Open Library', function (int $status) {
        Http::fake([
            'openlibrary.org/*' => Http::response(openLibraryWithGaps()),
            'www.googleapis.com/*' => Http::response('', $status),
        ]);

        $this->actingAs(User::factory()->create())->post('/books', ['isbn' => ISBN_PLATERO, 'title' => 'x', 'author' => 'y'])->assertSessionHasNoErrors();

        expect(Work::sole()->only(['title', 'cover_url']))->toBe(['title' => 'Platero y yo', 'cover_url' => null]);
    })->with(['caído' => 503, 'sin cuota' => 429]);

    it('con la cuota de Google agotada (429), una hora sin preguntarle', function () {
        Http::fake([
            'openlibrary.org/*' => Http::response(openLibraryWithGaps()),
            'www.googleapis.com/*' => Http::response('', 429),
        ]);

        (new GoogleBooks)->lookup(ISBN_PLATERO);
        (new GoogleBooks)->lookup('9780306406157');
        $this->travel(61)->minutes();
        (new GoogleBooks)->lookup('9780306406157');

        Http::assertSentCount(2);
    });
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
