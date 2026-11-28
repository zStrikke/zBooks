<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

/*
| Capturar un libro con cuenta (#130): en cualquier estado menos si ya lo tengo
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lucia_libera']);
    $this->marcos = User::factory()->create(['username' => 'marcos_lee']);
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'La sombra del viento']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => $this->lucia->id]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->zbid = $this->book->code()->formatted();
});

function capturar(User $user, array $datos = []): TestResponse
{
    return test()->actingAs($user)->post(route('books.catch.store', test()->zbid), [
        'comment' => 'Estaba en un banco de la estación de Sants.',
        'found' => 'none',
        'outcome' => 'keep',
        ...$datos,
    ]);
}

describe('acceso', function () {
    it('pide iniciar sesión y el email verificado (sin cuenta llega con la #131)', function () {
        $this->get(route('books.catch', $this->zbid))->assertRedirect('/login');
        $this->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep'])->assertRedirect('/login');
    })->group('critico');

    it('la ficha invita a capturarlo y el formulario pregunta dónde y qué haces con él', function () {
        $this->actingAs($this->marcos)->get('/b/'.$this->zbid)->assertSee(route('books.catch', $this->zbid), false);

        $this->actingAs($this->marcos)->get(route('books.catch', $this->zbid))
            ->assertOk()
            ->assertSeeText(['¡Lo has encontrado!', '¿Dónde lo encontraste?', 'Ciudad o pueblo', 'Un punto en el mapa', 'No decirlo', '¿Qué haces con él?', 'Me lo quedo para leerlo', 'Ya lo he dejado en otro sitio']);
    });

    it('nadie captura un libro que ya tiene: el formulario lleva a la ficha y el envío se rechaza', function () {
        $this->actingAs($this->lucia)->get(route('books.catch', $this->zbid))->assertRedirect(route('books.show', $this->zbid));

        capturar($this->lucia)->assertSessionHasErrors('book');
        expect($this->book->journalEntries()->where('type', JournalEntryType::Caught)->count())->toBe(0);
    })->group('critico');
});

describe('me lo quedo', function () {
    it('desde cualquier estado: pasa a mi estantería con una sola entrada «capturado»', function (BookStatus $estado, bool $conPoseedor) {
        $this->book->update(['status' => $estado, 'current_holder_id' => $conPoseedor ? $this->lucia->id : null]);

        capturar($this->marcos)->assertRedirect(route('books.caught', $this->zbid))->assertSessionHas('captured');

        $book = $this->book->fresh();
        expect($book->status)->toBe(BookStatus::OnShelf)
            ->and($book->current_holder_id)->toBe($this->marcos->id)
            ->and($book->journalEntries()->where('type', JournalEntryType::Caught)->count())->toBe(1)
            ->and($book->journalEntries()->where('type', JournalEntryType::Released)->count())->toBe(0);
    })->with([
        'liberado' => [BookStatus::Released, false],
        'en manos de un invitado' => [BookStatus::Caught, false],
        'en la estantería de otro usuario' => [BookStatus::OnShelf, true],
    ])->group('critico');

    it('guarda el comentario y, si lo cuenta, la ciudad con su punto aproximado', function () {
        capturar($this->marcos, ['found' => 'city', 'found_place' => 'Barcelona', 'found_latitude' => '41.3825', 'found_longitude' => '2.1769']);

        $entrada = $this->book->journalEntries()->where('type', JournalEntryType::Caught)->first();
        expect($entrada->body)->toBe('Estaba en un banco de la estación de Sants.')
            ->and($entrada->place_name)->toBe('Barcelona')
            ->and($entrada->location_kind)->toBe(LocationKind::City)
            ->and($entrada->user_id)->toBe($this->marcos->id);
    });

    it('o un punto concreto con el nombre del sitio', function () {
        capturar($this->marcos, ['found' => 'point', 'found_place' => 'Estación de Sants', 'found_latitude' => '41.379', 'found_longitude' => '2.140']);

        expect($this->book->journalEntries()->where('type', JournalEntryType::Caught)->first()->location_kind)->toBe(LocationKind::Point);
    });

    it('sin decir dónde no guarda ningún sitio', function () {
        capturar($this->marcos, ['found_place' => 'ignorado', 'found_latitude' => '1', 'found_longitude' => '1']);

        $entrada = $this->book->journalEntries()->where('type', JournalEntryType::Caught)->first();
        expect($entrada->place_name)->toBeNull()->and($entrada->location)->toBeNull();
    });

    it('la confirmación enseña el matasellos, su viaje y qué hacer ahora', function () {
        capturar($this->marcos, ['found' => 'city', 'found_place' => 'Barcelona', 'found_latitude' => '41.38', 'found_longitude' => '2.17']);

        $this->actingAs($this->marcos)->withSession(['captured' => $this->book->journalEntries()->latest('id')->value('id')])
            ->get(route('books.caught', $this->zbid))
            ->assertOk()
            ->assertSeeText(['Ya está en tu estantería', 'BARCELONA', 'Su viaje hasta ahora', 'Léelo con calma', 'Tú', 'Un usuario'])
            ->assertDontSee('lucia_libera');
    });

    it('la confirmación solo se ve justo después: si no, lleva a la ficha', function () {
        $this->actingAs($this->marcos)->get(route('books.caught', $this->zbid))->assertRedirect(route('books.show', $this->zbid));
    });
});

describe('ya lo he dejado en otro sitio', function () {
    it('deja «capturado» y «liberado» con el punto, y el libro queda liberado sin poseedor', function () {
        capturar($this->marcos, ['outcome' => 'left', 'left_place' => 'Biblioteca Carles Rahola', 'left_latitude' => '41.983', 'left_longitude' => '2.824']);

        $book = $this->book->fresh();
        $tipos = $book->journalEntries()->oldest('id')->pluck('type')->all();
        $liberacion = $book->journalEntries()->latest('id')->first();

        expect($tipos)->toBe([JournalEntryType::Registered, JournalEntryType::Caught, JournalEntryType::Released])
            ->and($book->status)->toBe(BookStatus::Released)
            ->and($book->current_holder_id)->toBeNull()
            ->and($liberacion->place_name)->toBe('Biblioteca Carles Rahola')
            ->and($liberacion->location_kind)->toBe(LocationKind::Point);
    })->group('critico');

    it('pide el punto y el nombre de donde lo dejó', function () {
        capturar($this->marcos, ['outcome' => 'left'])->assertSessionHasErrors(['left_latitude', 'left_longitude', 'left_place']);
        expect($this->book->fresh()->status)->toBe(BookStatus::OnShelf);
    });
});

describe('reglas', function () {
    it('el comentario no lleva enlaces ni pasa de 280 caracteres', function (string $comentario) {
        capturar($this->marcos, ['comment' => $comentario])->assertSessionHasErrors('comment');
    })->with([
        'enlace' => ['Mira www.spam.example'],
        'largo' => [str_repeat('a', 281)],
    ]);

    it('con ciudad o punto, pide elegir el sitio', function (string $donde) {
        capturar($this->marcos, ['found' => $donde])->assertSessionHasErrors(['found_place', 'found_latitude']);
    })->with(['city', 'point']);
});

describe('después de capturarlo', function () {
    it('si lo tenía otro usuario, a él le sigue en «De viaje» y no se inventa una liberación', function () {
        capturar($this->marcos);

        $this->actingAs($this->lucia)->get('/books')->assertSeeText(['De viaje', 'La sombra del viento']);
        expect($this->book->journalEntries()->where('type', JournalEntryType::Released)->count())->toBe(0);
    });

    it('el perfil cuenta los capturados', function () {
        capturar($this->marcos);

        $this->actingAs($this->marcos)->get('/u/marcos_lee')->assertSeeInOrder(['1', 'capturados']);
    });

    it('el diario público enseña la captura y su comentario, sin decir quién', function () {
        capturar($this->marcos, ['found' => 'city', 'found_place' => 'Barcelona', 'found_latitude' => '41.38', 'found_longitude' => '2.17']);
        $this->app['auth']->forgetGuards();

        $this->get('/b/'.$this->zbid)
            ->assertSeeText(['Capturado', 'Barcelona', '«Estaba en un banco de la estación de Sants.»'])
            ->assertDontSee('marcos_lee')
            ->assertDontSeeText('Dónde está');
    })->group('critico');
});

it('el autocompletado de ciudades pide a Nominatim solo poblaciones y devuelve el nombre corto', function () {
    Http::fake(['*' => Http::response([['display_name' => 'Girona, Gironès, Cataluña, España', 'name' => 'Girona', 'lat' => '41.98', 'lon' => '2.82']])]);

    $this->getJson(route('places.cities', ['q' => 'giro']))
        ->assertOk()
        ->assertJsonPath('results.0.name', 'Girona')
        ->assertJsonPath('results.0.label', 'Girona, Gironès, Cataluña, España');

    Http::assertSent(fn ($peticion) => str_contains($peticion->url(), 'featureType=settlement'));
});
