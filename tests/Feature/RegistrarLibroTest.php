<?php

use App\Books\Zbid;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\Http;

/*
| Registrar un libro (#108): obra, ejemplar con ZBID y primera entrada del diario
*/

beforeEach(function () {
    $this->user = User::factory()->create();
});

function bookData(array $changes = []): array
{
    return [
        'title' => 'La sombra del viento',
        'author' => 'Carlos Ruiz Zafón',
        'language' => 'es',
        'condition' => 'good',
        'note' => 'Me lo regaló mi abuela. Que llegue lejos.',
        ...$changes,
    ];
}

describe('acceso', function () {
    it('pide iniciar sesión', function () {
        $this->get('/books/new')->assertRedirect('/login');
        $this->post('/books', bookData())->assertRedirect('/login');
    })->group('critico');

    it('pide el email verificado', function () {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/books/new')
            ->assertRedirect(route('verification.notice'));
    })->group('critico');

    it('muestra el formulario', function () {
        $this->actingAs($this->user)->get('/books/new')
            ->assertOk()
            ->assertSeeText(['Registrar un libro', 'Ficha de alta del ejemplar', 'Título', 'Autor', 'Estado', 'Se asigna al registrar']);
    });

    it('el menú de usuario enlaza a registrar un libro', function () {
        $this->actingAs($this->user)->get('/')->assertSee(route('books.create'), false);
    });
});

describe('registrar', function () {
    it('crea la obra, el ejemplar en mi estantería y la primera entrada del diario', function () {
        $this->actingAs($this->user)->post('/books', bookData());

        $book = Book::sole();
        expect($book->status)->toBe(BookStatus::OnShelf)
            ->and($book->condition)->toBe(BookCondition::Good)
            ->and($book->registered_by)->toBe($this->user->id)
            ->and($book->current_holder_id)->toBe($this->user->id)
            ->and($book->note)->toBe('Me lo regaló mi abuela. Que llegue lejos.')
            ->and($book->work->title)->toBe('La sombra del viento')
            ->and($book->work->author)->toBe('Carlos Ruiz Zafón')
            ->and($book->work->language)->toBe('es')
            ->and($book->work->isbn)->toBeNull()
            ->and(Zbid::fromInput($book->zbid)?->value)->toBe($book->zbid);

        $entry = $book->journalEntries()->sole();
        expect($entry->type)->toBe(JournalEntryType::Registered)
            ->and($entry->user_id)->toBe($this->user->id);
    });

    it('lleva a la ficha, con el ZBID bien visible', function () {
        $response = $this->actingAs($this->user)->post('/books', bookData());
        $zbid = Book::sole()->code()->formatted();

        $response->assertRedirect("/b/{$zbid}");
        $this->actingAs($this->user)->followingRedirects()->post('/books', bookData(['title' => 'Otro']))
            ->assertSeeText(['¡Registrado!', 'Otro', 'En tu estantería'])
            ->assertDontSee('data-banner', false);
        $this->actingAs($this->user)->get("/b/{$zbid}")->assertSee($zbid);
    });

    it('solo título y autor son obligatorios', function () {
        $this->actingAs($this->user)
            ->post('/books', ['title' => 'Rayuela', 'author' => 'Julio Cortázar'])
            ->assertSessionHasNoErrors();

        $book = Book::sole();
        expect($book->condition)->toBeNull()->and($book->note)->toBeNull()->and($book->work->language)->toBeNull();
    });

    it('cada libro tiene su propio ZBID', function () {
        $this->actingAs($this->user)->post('/books', bookData());
        $this->actingAs($this->user)->post('/books', bookData());

        expect(Book::pluck('zbid')->unique())->toHaveCount(2);
    });

    it('una nota en blanco se guarda como null', function () {
        $this->actingAs($this->user)->post('/books', bookData(['note' => "  \n "]));

        expect(Book::sole()->note)->toBeNull();
    });
});

describe('ISBN', function () {
    // Ninguna API tiene estos ISBN de prueba: el registro usa lo escrito
    beforeEach(fn () => Http::fake());

    it('lo guarda como ISBN-13 sin guiones', function () {
        $this->actingAs($this->user)->post('/books', bookData(['isbn' => '0-306-40615-2']));

        expect(Work::sole()->isbn)->toBe('9780306406157');
    });

    it('si la obra con ese ISBN está borrada, crea una nueva en vez de dar un error 500 (#340)', function () {
        $deleted = Work::factory()->create(['isbn' => '9780306406157', 'title' => 'Datos malos']);
        $deleted->delete();

        $this->actingAs($this->user)->post('/books', bookData(['isbn' => '978-0-306-40615-7', 'title' => 'Bien escrito']))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        expect(Work::sole()->only(['isbn', 'title']))->toBe(['isbn' => '9780306406157', 'title' => 'Bien escrito'])
            ->and(Work::onlyTrashed()->sole()->id)->toBe($deleted->id);
    });

    it('un ejemplar cuya obra se borró sigue teniendo ficha (#340)', function () {
        $book = Book::factory()->for(Work::factory()->state(['title' => 'La edición borrada']))
            ->create(['registered_by' => $this->user->id, 'current_holder_id' => $this->user->id]);
        $book->work->delete();

        $this->actingAs($this->user)->get(route('books.show', $book->code()->formatted()))->assertOk()->assertSeeText('La edición borrada');
    });

    it('si la obra ya existe, la reutiliza sin cambiar sus datos', function () {
        $work = Work::factory()->create(['isbn' => '9780306406157', 'title' => 'Título original']);

        $this->actingAs($this->user)->post('/books', bookData(['isbn' => '978-0-306-40615-7', 'title' => 'Escrito distinto']));

        expect(Work::count())->toBe(1)
            ->and(Book::sole()->work_id)->toBe($work->id)
            ->and($work->fresh()->title)->toBe('Título original');
    });

    it('sin ISBN, cada ejemplar tiene su propia obra', function () {
        $this->actingAs($this->user)->post('/books', bookData());
        $this->actingAs($this->user)->post('/books', bookData());

        expect(Work::count())->toBe(2);
    });

    it('rechaza un ISBN que no es válido', function () {
        $this->actingAs($this->user)
            ->from('/books/new')
            ->post('/books', bookData(['isbn' => '978-0-306-40615-8']))
            ->assertRedirect('/books/new')
            ->assertSessionHasErrors(['isbn' => 'El ISBN no es válido: revisa las 10 o 13 cifras junto al código de barras.']);

        expect(Book::count())->toBe(0);
    });
});

describe('validación', function () {
    it('no registra sin los datos obligatorios o con datos fuera de lo permitido', function (array $changes, string $field) {
        $this->actingAs($this->user)
            ->post('/books', bookData($changes))
            ->assertSessionHasErrors($field);

        expect(Book::count())->toBe(0)->and(Work::count())->toBe(0);
    })->with([
        'sin título' => [['title' => ''], 'title'],
        'sin autor' => [['author' => '  '], 'author'],
        'nota de más de 280' => [['note' => str_repeat('a', 281)], 'note'],
        'estado inventado' => [['condition' => 'roto'], 'condition'],
        'idioma inventado' => [['language' => 'klingon'], 'language'],
    ]);
});

describe('ficha', function () {
    it('acepta el ZBID como lo escriba una persona y redirige a su forma con guion', function () {
        $book = Book::factory()->for($this->user, 'holder')->create(['registered_by' => $this->user->id]);
        $formatted = $book->code()->formatted();

        $this->actingAs($this->user)->get('/b/'.strtolower($book->zbid))->assertRedirect("/b/{$formatted}")->assertStatus(301);
    });

    it('otro miembro ve la ficha pública, sin lo que solo es del poseedor', function () {
        $book = Book::factory()->create();

        $this->actingAs($this->user)->get('/b/'.$book->code()->formatted())
            ->assertOk()
            ->assertSeeText('¿Lo tienes en la mano?')
            ->assertDontSeeText(['Su etiqueta', 'Corregir datos']);
    })->group('critico');

    it('un ZBID que no existe o no es válido da 404', function (string $code) {
        $this->actingAs($this->user)->get("/b/{$code}")->assertNotFound();
    })->with(['no existe' => '0000-0000', 'no es válido' => 'UUUU-UUUU']);
});
