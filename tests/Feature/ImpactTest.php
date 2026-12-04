<?php

use App\Actions\Books\ClaimCapture;
use App\Actions\Books\MarkLostBooks;
use App\Actions\Books\MeasureImpact;
use App\Actions\Books\RetireBook;
use App\Books\Impact;
use App\Models\User;
use App\Users\ProfileStats;

/*
| Lo que han provocado tus libros (#270): lectores, km y cuántos siguen en
| circulación, con lo que ya hay. En la ficha, sin decir quién (ADR-0010).
*/

beforeEach(function () {
    // Algunos tests registran más libros de los que caben en un día (#265)
    config(['zbooks.books.daily_limit' => 10]);
    $this->lucia = User::factory()->create(['username' => 'lucia']);
    $this->marcos = User::factory()->create();
    $this->book = newBook($this->lucia);
});

function impact(User $user): Impact
{
    return app(MeasureImpact::class)->forUser($user);
}

describe('lectores', function () {
    it('cuenta personas distintas con cuenta, sin contarte a ti', function () {
        releaseAt($this->book, $this->lucia);
        catchIt($this->book, $this->marcos, ['outcome' => 'left', 'left_latitude' => 41.41, 'left_longitude' => 2.17, 'left_place' => 'Otro banco']);
        catchIt($this->book, $this->lucia, ['outcome' => 'left', 'left_latitude' => 41.42, 'left_longitude' => 2.17, 'left_place' => 'Y otro']);
        catchIt($this->book, $this->marcos);

        expect(impact($this->lucia)->readers)->toBe(1);
    });

    it('un invitado cuenta solo si reclamó la captura', function () {
        releaseAt($this->book, $this->lucia);
        $guest = catchIt($this->book, null);
        expect(impact($this->lucia)->readers)->toBe(0);

        app(ClaimCapture::class)->claim($this->marcos, $guest);
        expect(impact($this->lucia)->readers)->toBe(1);
    });

    it('suma los lectores de todos tus libros', function () {
        $other = newBook($this->lucia);
        releaseAt($this->book, $this->lucia);
        releaseAt($other, $this->lucia);
        catchIt($this->book, $this->marcos);
        catchIt($other, User::factory()->create());

        expect(impact($this->lucia)->readers)->toBe(2);
    });
});

it('los km son aproximados si alguna parada es de solo la ciudad', function () {
    releaseAt($this->book, $this->lucia);
    expect(impact($this->lucia)->approximate)->toBeFalse();

    catchIt($this->book, $this->marcos, [...inLisbon(), 'found' => 'city']);

    expect(impact($this->lucia)->approximate)->toBeTrue()
        ->and(impact($this->lucia)->kmLabel())->toStartWith('≈ ');
});

it('un libro borrado no cuenta', function () {
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, $this->marcos, inLisbon());
    $this->book->delete();

    expect(impact($this->lucia))->readers->toBe(0)->km->toBe(0.0);
});

it('un amigo lee «sus libros», no «tus libros»', function () {
    app()->setLocale('es');
    $view = view('profile.show', ['user' => $this->lucia, 'stats' => ProfileStats::for($this->lucia), 'impact' => impact($this->lucia), 'own' => false])->render();

    expect($view)->toContain('Lo que han provocado sus libros')->not->toContain('tus libros');
});

it('los km suman el viaje de todos tus libros', function () {
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, $this->marcos, inLisbon());

    expect(impact($this->lucia)->km)->toBeGreaterThan(1000)->toBeLessThan(1100);
});

it('en circulación: tus libros que no están en tu estantería, ni perdidos ni retirados', function () {
    $released = newBook($this->lucia);
    $caught = newBook($this->lucia);
    $lost = newBook($this->lucia);
    $retired = newBook($this->lucia);
    releaseAt($released, $this->lucia);
    releaseAt($caught, $this->lucia);
    catchIt($caught, $this->marcos);
    app(RetireBook::class)->retire($this->lucia, $retired->fresh());
    releaseAt($lost, $this->lucia);
    $this->travel(13)->months();
    app(MarkLostBooks::class)->markLost();
    releaseAt($this->book, $this->lucia);

    // El de la estantería de Marcos y el último liberado; no el perdido, ni el retirado
    expect(impact($this->lucia)->inCirculation)->toBe(2);
});

it('el perfil enseña lo que han provocado tus libros', function () {
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, $this->marcos, inLisbon());

    $page = $this->actingAs($this->lucia)->get(route('profile.show', 'lucia'))
        ->assertSeeText('Lo que han provocado tus libros');
    $text = preg_replace('/\s+/', ' ', strip_tags($page->getContent()));

    expect($text)->toMatch('/ 1 lector al que han llegado tus libros /')
        ->toMatch('/ 1\.0\d\d km que han viajado entre todos /')
        ->toMatch('/ 1 sigue en circulación ahora /');
});

describe('en la ficha del libro', function () {
    it('dice a cuántos lectores ha llegado y los km, en la privada y en la pública, sin decir quién', function () {
        releaseAt($this->book, $this->lucia);
        catchIt($this->book, $this->marcos, inLisbon());
        $book = $this->book->fresh();

        // Sin sesión, la pública
        $this->get(route('books.public.show', $book->public_id))
            ->assertSeeText('Ha llegado a 1 lector')
            ->assertDontSeeText($this->marcos->username);
        $this->actingAs($this->marcos)->get(route('books.show', $book->code()->formatted()))
            ->assertSeeText('Ha llegado a 1 lector')
            ->assertSeeText('1.0');
    });

    it('con 0 km (liberado y capturado en el mismo banco) no enseña los km', function () {
        releaseAt($this->book, $this->lucia);
        catchIt($this->book, $this->marcos, ['found' => 'point', 'found_latitude' => 41.4036, 'found_longitude' => 2.1744, 'found_place' => 'El mismo banco']);

        $page = $this->actingAs($this->lucia)->get(route('books.show', $this->book->fresh()->code()->formatted()));
        $text = preg_replace('/\s+/', ' ', strip_tags($page->getContent()));

        expect($text)->toContain('Ha llegado a 1 lector')->not->toMatch('/Ha llegado a 1 lector · 0 km/');
    });

    it('sin lectores ni viaje no dice nada', function () {
        $this->actingAs($this->lucia)->get(route('books.show', $this->book->code()->formatted()))
            ->assertDontSeeText('Ha llegado a');
    });
});
