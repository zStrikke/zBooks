<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;

/*
| Libros cerca (#172): con Mi zona encendida, los libros liberados cuya última
| ubicación cae dentro del radio, del más cerca al más lejos. Nunca quién los
| dejó (ADR-0010); la zona solo la ve su dueño.
*/

const PLACA_DEL_SOL = [41.4036, 2.1744];

beforeEach(function () {
    $this->ana = User::factory()->create(['username' => 'ana_lee']);
    $this->lucia = User::factory()->create(['username' => 'lucia_libera']);
});

function giveZone(User $user, bool $active = true, int $radius = 2500): void
{
    $user->homeZone()->create([
        'kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(...PLACA_DEL_SOL), 'radius_m' => $radius, 'is_active' => $active,
    ]);
}

/** Un libro liberado por $by en un punto a $north km al norte y $east km al este de la plaça del Sol */
function releasedNear(User $by, string $title, float $north, float $east = 0, BookStatus $status = BookStatus::Released): Book
{
    $book = Book::factory()->for(Work::factory()->state(['title' => $title]))
        ->create(['registered_by' => $by->id, 'current_holder_id' => null, 'status' => $status]);
    $book->journalEntries()->create(['user_id' => $by->id, 'type' => JournalEntryType::Registered]);
    $book->journalEntries()->create([
        'user_id' => $by->id, 'type' => JournalEntryType::Released, 'place_name' => "Sitio de {$title}",
        'location' => Point::makeGeodetic(PLACA_DEL_SOL[0] + $north / 111.2, PLACA_DEL_SOL[1] + $east / 83.4),
        'location_kind' => LocationKind::Point,
    ]);

    return $book;
}

it('pide iniciar sesión y el email verificado', function () {
    $this->get(route('books.nearby'))->assertRedirect('/login');
    $this->actingAs(User::factory()->unverified()->create())->get(route('books.nearby'))->assertRedirect(route('verification.notice'));
})->group('critico');

it('lista los libros liberados dentro de la zona, del más cerca al más lejos, con su distancia aproximada', function () {
    giveZone($this->ana);
    releasedNear($this->lucia, 'La sombra del viento', 0, 1.8);
    releasedNear($this->lucia, 'Persépolis', 0.9);
    releasedNear($this->lucia, 'Lejísimos', 5);

    $this->actingAs($this->ana)->get(route('books.nearby'))
        ->assertOk()
        ->assertSeeText(['Libros cerca*', 'Libros liberados en tu zona', '2 libros, del más cerca al más lejos'])
        ->assertSeeTextInOrder(['Persépolis', '≈ 0,9 km', 'Sitio de Persépolis', 'La sombra del viento', '≈ 1,8 km'])
        ->assertDontSeeText('Lejísimos')
        ->assertSee('x-data="nearbyMap(', false);
})->group('critico');

it('los puntos del mapa se nombran como su fila y la ayuda dice que se pueden pulsar (#295)', function () {
    giveZone($this->ana);
    releasedNear($this->lucia, 'Rayuela', 0.9);
    releasedNear($this->lucia, 'Momo', 1.8);

    $this->actingAs($this->ana)->get(route('books.nearby'))
        // Botones accesibles en el orden de la lista: «1. Título, a 0,9 km»
        ->assertSee('1. Rayuela, a 0,9 km', false)
        ->assertSee('2. Momo, a 1,8 km', false)
        ->assertSee('data-nearby-row="1"', false)
        ->assertSeeText('Pulsa un número para ver su libro en la lista. También puedes recorrerlos con el tabulador.')
        ->assertSeeText('Toca un número para ver qué libro es.')
        // Ya no es una imagen: dentro hay botones
        ->assertSee('role="group"', false);
});

it('solo los liberados: ni los de una estantería, ni los que tiene un lector, ni los perdidos', function () {
    giveZone($this->ana);
    releasedNear($this->lucia, 'En una estantería', 0.5, status: BookStatus::OnShelf);
    releasedNear($this->lucia, 'En manos de un lector', 0.5, status: BookStatus::Caught);
    releasedNear($this->lucia, 'Perdido hace tiempo', 0.5, status: BookStatus::Lost);
    releasedNear($this->lucia, 'Esperando lector', 0.5);

    $this->actingAs($this->ana)->get(route('books.nearby'))
        ->assertSeeText('Esperando lector')
        ->assertDontSeeText(['En una estantería', 'En manos de un lector', 'Perdido hace tiempo']);
})->group('critico');

it('cuenta su última ubicación: si lo volvieron a dejar lejos, ya no sale', function () {
    giveZone($this->ana);
    $book = releasedNear($this->lucia, 'Se fue a Girona', 0.5);
    $book->journalEntries()->create(['by_guest' => true, 'type' => JournalEntryType::Released, 'place_name' => 'Girona',
        'location' => Point::makeGeodetic(41.9794, 2.8214), 'location_kind' => LocationKind::Point]);

    $this->actingAs($this->ana)->get(route('books.nearby'))->assertDontSeeText('Se fue a Girona');
});

it('nunca dice quién lo dejó ni la hora exacta', function () {
    giveZone($this->ana);
    releasedNear($this->lucia, 'Persépolis', 0.9);

    $html = $this->actingAs($this->ana)->get(route('books.nearby'))->getContent();
    $text = preg_replace('/\s+/', ' ', strip_tags((string) preg_replace('#<script.*?</script>#s', '', (string) $html)));

    expect($html)->not->toContain('lucia_libera')
        ->and($text)->not->toMatch('/\b([01]?\d|2[0-3]):[0-5]\d\b/');
})->group('critico');

it('enlaza cada libro a su ficha pública, sin el ZBID (#230)', function () {
    giveZone($this->ana);
    $book = releasedNear($this->lucia, 'Persépolis', 0.9);

    $this->actingAs($this->ana)->get(route('books.nearby'))
        ->assertSee(route('books.public.show', $book->public_id), false)
        ->assertDontSee($book->code()->formatted());
});

it('sin zona, invita a elegirla', function () {
    $this->actingAs($this->ana)->get(route('books.nearby'))
        ->assertOk()
        ->assertSeeText(['Elige por dónde te mueves', 'Elegir mi zona'])
        ->assertSee(route('account').'#zone', false)
        ->assertDontSee('x-data="nearbyMap(', false);
});

it('con la zona apagada, invita a encenderla y no busca', function () {
    giveZone($this->ana, active: false);
    releasedNear($this->lucia, 'Persépolis', 0.9);

    $this->actingAs($this->ana)->get(route('books.nearby'))
        ->assertSeeText(['Tu zona está apagada', 'Encender Mi zona'])
        ->assertSee(route('account.zone.toggle'), false)
        ->assertDontSeeText('Persépolis');
});

it('con la zona encendida y ningún libro, lo dice y propone liberar uno o ampliar la zona', function () {
    giveZone($this->ana);

    $this->actingAs($this->ana)->get(route('books.nearby'))
        ->assertSeeText(['Ningún libro liberado por tu zona', 'a menos de 2,5 km', 'Liberar un libro', 'Ampliar mi zona'])
        ->assertSee('x-data="nearbyMap(', false);
});

it('el menú lleva a «Libros cerca»', function () {
    $this->actingAs($this->ana)->get('/')->assertSee(route('books.nearby'), false);
});
