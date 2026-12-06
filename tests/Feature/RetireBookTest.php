<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use App\Notifications\BookCaught;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
| Retirar un libro de zBooks (#224): solo quien lo registró y con el libro en su
| estantería. Se deshace liberándolo desde «Retirados» o con una captura.
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lucia_libera']);
    $this->marcos = User::factory()->create(['username' => 'marcos_lee']);
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'La sombra del viento']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => $this->lucia->id]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->zbid = $this->book->code()->formatted();
});

function retireBook(User $user): TestResponse
{
    return test()->actingAs($user)->post(route('books.retire.store', test()->zbid));
}

describe('acceso', function () {
    it('pide iniciar sesión', function () {
        $this->get(route('books.retire', $this->zbid))->assertRedirect('/login');
        $this->post(route('books.retire.store', $this->zbid))->assertRedirect('/login');
    })->group('critico');

    it('quien lo registró y lo tiene ve el aviso en la ficha y la confirmación', function () {
        $this->actingAs($this->lucia)->get('/b/'.$this->zbid)
            ->assertSeeText(['Retirar de zBooks', 'Solo lo ves tú porque lo registraste y lo tienes en tu estantería.'])
            ->assertSee(route('books.retire', $this->zbid), false);

        $this->actingAs($this->lucia)->get(route('books.retire', $this->zbid))
            ->assertOk()
            ->assertSeeText(['¿Retirar «La sombra del viento» de zBooks?', 'Su viaje, su diario y sus reseñas se quedan, y su diario termina aquí.', 'Sí, retirarlo', 'Cancelar']);
    });

    it('quien lo tiene sin haberlo registrado no puede retirarlo', function () {
        $this->book->forceFill(['current_holder_id' => $this->marcos->id])->save();

        $this->actingAs($this->marcos)->get('/b/'.$this->zbid)->assertDontSeeText('Retirar de zBooks');
        $this->actingAs($this->marcos)->get(route('books.retire', $this->zbid))->assertNotFound();
        retireBook($this->marcos)->assertNotFound();

        expect($this->book->fresh()->status)->toBe(BookStatus::OnShelf);
    })->group('critico');

    it('quien lo registró no puede retirarlo si no lo tiene en su estantería', function (BookStatus $status, bool $withMarcos) {
        $this->book->forceFill(['status' => $status, 'current_holder_id' => $withMarcos ? $this->marcos->id : null])->save();

        retireBook($this->lucia)->assertNotFound();

        expect($this->book->fresh()->status)->toBe($status);
    })->with([
        'liberado' => [BookStatus::Released, false],
        'en manos de un invitado' => [BookStatus::Caught, false],
        'en la estantería de otro' => [BookStatus::OnShelf, true],
    ])->group('critico');

    it('no se retira dos veces', function () {
        retireBook($this->lucia)->assertRedirect();

        retireBook($this->lucia)->assertNotFound();
        expect($this->book->journalEntries()->where('type', JournalEntryType::Archived)->count())->toBe(1);
    });
});

describe('retirar', function () {
    it('pasa a archivado y el diario termina con la marca «Retirado»', function () {
        retireBook($this->lucia)->assertRedirect(route('books.show', $this->zbid))->assertSessionHas('notice', ['at' => 'book', 'text' => __('Retired. You will find it in «Retired», in My books.')]);

        $book = $this->book->fresh();
        $entry = $book->journalEntries()->latest('id')->first();

        expect($book->status)->toBe(BookStatus::Archived)
            ->and($entry->type)->toBe(JournalEntryType::Archived)
            ->and($entry->user_id)->toBe($this->lucia->id)
            ->and($entry->location)->toBeNull();
    })->group('critico');

    it('avisa de que lo ha retirado, sin el código interno del aviso', function () {
        $this->actingAs($this->lucia)->followingRedirects()->post(route('books.retire.store', $this->zbid))
            ->assertSeeText('Retirado. Lo tienes en Mis libros, en «Retirados».')
            ->assertDontSeeText('book-retired');
    });

    it('la ficha pública enseña la marca final sin decir quién lo retiró', function () {
        retireBook($this->lucia);

        $this->actingAs($this->marcos)->get('/b/'.$this->zbid)
            ->assertOk()
            ->assertSeeText(['Retirado', 'Fuera de circulación: fin del viaje.'])
            ->assertDontSeeText('lucia_libera');
    });

    it('sale de su estantería y queda en Mis libros bajo «Retirados»', function () {
        retireBook($this->lucia);

        $this->actingAs($this->lucia)->get('/books')
            ->assertOk()
            ->assertDontSeeText('En tu estantería')
            ->assertSeeTextInOrder(['Retirados', 'La sombra del viento'])
            ->assertSeeText('0 ejemplares en tu estantería · 1 retirado')
            ->assertDontSeeText('Cuando liberes uno');
    });

    it('conserva el diario y las reseñas, pero ya no se puede reseñar', function () {
        $this->book->reviews()->create(['user_id' => $this->marcos->id, 'rating' => 4, 'body' => 'Lo encontré en un banco y me atrapó.']);

        retireBook($this->lucia);

        expect($this->book->journalEntries()->count())->toBe(2)
            ->and($this->book->reviews()->count())->toBe(1);

        $this->actingAs($this->lucia)->get('/b/'.$this->zbid)
            ->assertSeeText('Lo encontré en un banco y me atrapó.')
            ->assertDontSeeText('Publicar reseña');
        $this->actingAs($this->lucia)
            ->post(route('books.review.store', $this->zbid), ['rating' => 5, 'body' => str_repeat('Una reseña larga. ', 3)])
            ->assertForbidden();
    });
});

it('su poseedor abre la ficha pública sin el formulario de reseñar (#230)', function () {
    $this->actingAs($this->lucia)->get(route('books.public.show', $this->book->public_id))
        ->assertOk()
        ->assertDontSeeText('Publicar reseña');
});

describe('deshacer', function () {
    it('quien lo registró lo vuelve a liberar desde la ficha', function () {
        retireBook($this->lucia);

        $this->actingAs($this->lucia)->get('/b/'.$this->zbid)
            ->assertSee(route('books.release', $this->zbid), false)
            ->assertDontSeeText('Retirar de zBooks');

        $this->actingAs($this->lucia)->post(route('books.release.store', $this->zbid), [
            'latitude' => '41.387917', 'longitude' => '2.185167', 'place_name' => 'Biblioteca de Gràcia',
        ])->assertRedirect(route('books.show', $this->zbid));

        expect($this->book->fresh()->status)->toBe(BookStatus::Released);
    })->group('critico');

    it('para los demás, también invitados, se puede capturar; quien lo retiró solo lo libera', function () {
        retireBook($this->lucia);
        auth()->logout();

        $this->get('/b/'.$this->zbid)->assertSee(route('books.catch', $this->zbid), false);
        $this->get(route('books.catch', $this->zbid))->assertOk();
        $this->actingAs($this->marcos)->get('/b/'.$this->zbid)->assertSee(route('books.catch', $this->zbid), false);

        $this->actingAs($this->lucia)->get(route('books.catch', $this->zbid))->assertRedirect(route('books.show', $this->zbid));
        $this->actingAs($this->lucia)->get('/b/'.$this->zbid)->assertDontSee(route('books.catch', $this->zbid), false);
    })->group('critico');

    it('capturarlo lo devuelve a circulación, el viaje sigue y avisa a quien lo registró', function () {
        Notification::fake();
        retireBook($this->lucia);

        $this->actingAs($this->marcos)->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep'])
            ->assertRedirect(route('books.caught', $this->zbid));

        $book = $this->book->fresh();
        expect($book->status)->toBe(BookStatus::OnShelf)
            ->and($book->current_holder_id)->toBe($this->marcos->id);
        Notification::assertSentTo($this->lucia, BookCaught::class);

        $this->actingAs($this->marcos)->get('/b/'.$this->zbid)
            ->assertSeeTextInOrder(['Retirado', 'Capturado', 'Ha vuelto a aparecer: el viaje sigue.']);
        // La confirmación de la captura tampoco dice quién lo retiró
        $this->actingAs($this->marcos)->withSession(['captured' => $book->journalEntries()->latest('id')->value('id')])
            ->get(route('books.caught', $this->zbid))
            ->assertSeeTextInOrder(['Registrado', 'Un usuario', 'Retirado', 'Fuera de circulación: fin del viaje.', 'Capturado', 'Tú']);
    })->group('critico');
});
