<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;

/*
| Mis libros: sello «Capturado por ti» (#294). Se marca la excepción: los libros que
| capturaste sin haberlos registrado. Solo en Mis libros, que es privado (ADR-0010).
*/

beforeEach(function () {
    $this->ana = User::factory()->create(['username' => 'ana_registra']);
    $this->marcos = User::factory()->create(['username' => 'marcos_captura']);

    // Ana lo registra y lo libera; Marcos lo captura en el Mercat de la Llibertat el 28 de noviembre
    $this->caught = Book::factory()->for(Work::factory()->state(['title' => 'Nada', 'author' => 'Carmen Laforet']))
        ->create(['registered_by' => $this->ana->id, 'current_holder_id' => $this->marcos->id, 'status' => BookStatus::OnShelf]);
    $this->caught->journalEntries()->create(['user_id' => $this->ana->id, 'type' => JournalEntryType::Registered]);
    $this->caught->journalEntries()->forceCreate([
        'user_id' => $this->marcos->id, 'type' => JournalEntryType::Caught, 'created_at' => '2026-11-28 12:00:00',
        'place_name' => 'el Mercat de la Llibertat', 'location' => Point::makeGeodetic(41.40, 2.15), 'location_kind' => LocationKind::Point,
    ]);
});

/** Un libro registrado por $user, con el estado y quien lo tiene que se pidan */
function registeredBy(User $user, string $title, array $attributes = []): Book
{
    $book = Book::factory()->for(Work::factory()->state(['title' => $title]))
        ->create(['registered_by' => $user->id, 'current_holder_id' => $user->id, ...$attributes]);
    $book->journalEntries()->create(['user_id' => $user->id, 'type' => JournalEntryType::Registered]);

    return $book;
}

it('un libro que capturaste sin haberlo registrado lleva el sello, con texto accesible', function () {
    $this->actingAs($this->marcos)->get('/books')
        ->assertOk()
        ->assertSeeInOrder(['Nada', 'Capturado por ti', 'Carmen Laforet'])
        ->assertSee('data-caught-stamp', false)
        // La leyenda de arriba explica el sello
        ->assertSeeText('Siguen aquí mientras los tengas. Los que registraste tú, siempre, estén donde estén.');
});

it('bajo el título, el autor y dónde lo capturaste, con la fecha', function () {
    $this->actingAs($this->marcos)->get('/books')
        ->assertSeeText('Carmen Laforet · en el Mercat de la Llibertat')
        ->assertSeeText('28 nov. 2026');
});

it('la fecha es la de Madrid: capturado a las 00:30 del 29, sale el 29', function () {
    $this->caught->latestCatch()->first()->forceFill(['created_at' => '2026-11-28 23:30:00'])->save();

    $this->actingAs($this->marcos)->get('/books')->assertSeeText('29 nov. 2026')->assertDontSeeText('28 nov. 2026');
});

it('capturado sin decir dónde, lleva el sello y el autor, sin «en …»', function () {
    $this->caught->latestCatch()->first()->update(['place_name' => null, 'location' => null, 'location_kind' => null]);

    $this->actingAs($this->marcos)->get('/books')
        ->assertSee('data-caught-stamp', false)
        ->assertSeeText('Carmen Laforet')
        ->assertDontSeeText('Carmen Laforet · en');
});

it('los que registraste tú no llevan sello: ni en la estantería, ni de viaje, ni retirados', function () {
    registeredBy($this->ana, 'Tokio blues');
    registeredBy($this->ana, 'Rayuela', ['current_holder_id' => null, 'status' => BookStatus::Released]);
    registeredBy($this->ana, 'Momo', ['status' => BookStatus::Archived]);

    $html = $this->actingAs($this->ana)->get('/books')
        ->assertSeeText(['Tokio blues', 'Rayuela', 'Momo', 'Nada'])
        ->getContent();

    // «Nada» va de viaje para Ana (lo tiene Marcos) y tampoco lleva sello
    expect($html)->not->toContain('data-caught-stamp')
        ->and($html)->not->toContain('Siguen aquí mientras los tengas');
});

it('la ficha pública no dice quién lo registró ni quién lo capturó', function () {
    $zbid = $this->caught->code()->formatted();

    foreach ([null, User::factory()->create()] as $visitor) {
        $response = $visitor ? $this->actingAs($visitor)->get('/b/'.$zbid) : $this->get('/b/'.$zbid);
        $response->assertOk()
            ->assertDontSee('ana_registra')
            ->assertDontSee('marcos_captura')
            ->assertDontSee('data-caught-stamp', false)
            ->assertDontSeeText('Capturado por ti');
    }
});
