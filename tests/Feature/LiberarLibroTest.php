<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\Work;
use Illuminate\Testing\TestResponse;

/*
| Liberar un libro (#129): el poseedor lo deja en un sitio público con su punto exacto
*/

beforeEach(function () {
    $this->user = User::factory()->create(['username' => 'lectora_secreta']);
    $this->book = Book::factory()
        ->for(Work::factory()->state(['title' => 'La sombra del viento']))
        ->create(['registered_by' => $this->user->id, 'current_holder_id' => $this->user->id]);
    $this->book->journalEntries()->create(['user_id' => $this->user->id, 'type' => JournalEntryType::Registered]);
    $this->zbid = $this->book->code()->formatted();
    $this->datos = [
        'latitude' => '41.387917',
        'longitude' => '2.185167',
        'place_name' => 'Banco junto a la Cascada',
        'hint' => 'Debajo del banco verde, dentro de una bolsa.',
    ];
});

function liberar(array $datos = []): TestResponse
{
    return test()->actingAs(test()->user)->post(route('books.release.store', test()->zbid), [...test()->datos, ...$datos]);
}

describe('acceso', function () {
    it('pide iniciar sesión y el email verificado', function () {
        $this->get(route('books.release', $this->zbid))->assertRedirect('/login');
        $this->post(route('books.release.store', $this->zbid), $this->datos)->assertRedirect('/login');
    })->group('critico');

    it('solo lo libera su poseedor: a los demás, 404 y el libro no se mueve', function () {
        $otra = User::factory()->create();

        $this->actingAs($otra)->get(route('books.release', $this->zbid))->assertNotFound();
        $this->actingAs($otra)->post(route('books.release.store', $this->zbid), $this->datos)->assertNotFound();

        expect($this->book->fresh()->status)->toBe(BookStatus::OnShelf)
            ->and(JournalEntry::where('type', JournalEntryType::Released)->count())->toBe(0);
    })->group('critico');

    it('un libro ya liberado no se puede volver a liberar', function () {
        liberar()->assertRedirect();

        liberar()->assertNotFound();
        expect(JournalEntry::where('type', JournalEntryType::Released)->count())->toBe(1);
    })->group('critico');

    it('la ficha del poseedor enlaza a liberar y el formulario avisa de solo sitios públicos', function () {
        $this->actingAs($this->user)->get('/b/'.$this->zbid)->assertSee(route('books.release', $this->zbid), false);

        $this->actingAs($this->user)->get(route('books.release', $this->zbid))
            ->assertOk()
            ->assertSeeText(['Liberar el libro', 'Solo sitios públicos:', 'Nunca un domicilio', 'Nombre del sitio', 'Pista para encontrarlo']);
    });
});

describe('liberar', function () {
    it('deja la entrada «liberado» con el punto exacto y el libro sin poseedor', function () {
        liberar()->assertRedirect(route('books.show', $this->zbid))->assertSessionHas('status', 'book-released');

        $book = $this->book->fresh();
        $entrada = $book->journalEntries()->latest('id')->first();

        expect($book->status)->toBe(BookStatus::Released)
            ->and($book->current_holder_id)->toBeNull()
            ->and($entrada->type)->toBe(JournalEntryType::Released)
            ->and($entrada->user_id)->toBe($this->user->id)
            ->and($entrada->place_name)->toBe('Banco junto a la Cascada')
            ->and($entrada->body)->toBe('Debajo del banco verde, dentro de una bolsa.')
            ->and($entrada->location_kind)->toBe(LocationKind::Point)
            ->and($entrada->location->getLatitude())->toEqualWithDelta(41.387917, 0.000001)
            ->and($entrada->location->getLongitude())->toEqualWithDelta(2.185167, 0.000001);
    })->group('critico');

    it('pide el punto y el nombre del sitio; la pista es opcional', function () {
        liberar(['latitude' => '', 'longitude' => '', 'place_name' => ''])->assertSessionHasErrors(['latitude', 'longitude', 'place_name']);
        expect($this->book->fresh()->status)->toBe(BookStatus::OnShelf);

        liberar(['hint' => ''])->assertSessionHasNoErrors();
        expect($this->book->fresh()->journalEntries()->latest('id')->first()->body)->toBeNull();
    });

    it('ni el sitio ni la pista pueden llevar enlaces, y la pista tiene un máximo', function (string $campo, string $valor) {
        liberar([$campo => $valor])->assertSessionHasErrors($campo);
    })->with([
        'enlace en la pista' => ['hint', 'Míralo en https://spam.example'],
        'web en el sitio' => ['place_name', 'Visita compra-barato.com'],
        'pista larga' => ['hint', str_repeat('a', 281)],
    ]);

    it('rechaza coordenadas fuera del mundo', function () {
        liberar(['latitude' => '91', 'longitude' => '181'])->assertSessionHasErrors(['latitude', 'longitude']);
    });
});

describe('después de liberarlo', function () {
    beforeEach(fn () => liberar());

    it('la ficha pública dice dónde está, con su pista y el asterisco, sin decir quién', function () {
        $this->app['auth']->forgetGuards();

        $this->get('/b/'.$this->zbid)
            ->assertOk()
            ->assertSeeText(['Liberado, esperando lector', 'Dónde está*', 'Banco junto a la Cascada', 'Debajo del banco verde', 'Es la última ubicación registrada'])
            ->assertDontSee('lectora_secreta')
            ->assertDontSee(route('profile.show', 'lectora_secreta'), false);
    })->group('critico');

    it('quien lo liberó ya no es su poseedor: ve la ficha pública y el aviso de liberado', function () {
        $this->actingAs($this->user)->get('/b/'.$this->zbid)
            ->assertSeeText('¡Liberado!')
            ->assertDontSeeText(['Su etiqueta', 'Corregir datos']);
    });

    it('Mis libros lo enseña en «De viaje» con el sitio', function () {
        $this->actingAs($this->user)->get('/books')
            ->assertOk()
            ->assertSeeText(['De viaje', 'La sombra del viento', 'Liberado en Banco junto a la Cascada*', 'Última ubicación registrada.'])
            ->assertSeeText('0 ejemplares en tu estantería · 1 de viaje');
    });

    it('«De viaje» no enseña libros de otros', function () {
        $ajeno = Book::factory()->for(Work::factory()->state(['title' => 'Libro ajeno']))->create(['current_holder_id' => null, 'status' => BookStatus::Released]);

        $this->actingAs($this->user)->get('/books')->assertDontSeeText('Libro ajeno');
        expect($this->user->travellingBooks()->pluck('id')->all())->toBe([$this->book->id])->not->toContain($ajeno->id);
    });

    it('el perfil cuenta los libros liberados', function () {
        $this->actingAs($this->user)->get('/u/lectora_secreta')->assertSeeInOrder(['1', 'liberados']);
    });
});

it('un libro en la estantería de alguien no dice dónde estuvo', function () {
    liberar();
    // Lo vuelve a tener un usuario (la captura llega con la #130)
    $this->book->fresh()->update(['status' => BookStatus::OnShelf, 'current_holder_id' => User::factory()->create()->id]);

    expect($this->book->fresh()->whereabouts())->toBeNull();
    $this->get('/b/'.$this->zbid)->assertDontSeeText(['Dónde está', 'Banco junto a la Cascada*']);
})->group('critico');
