<?php

use App\Actions\Books\CaptureBook;
use App\Actions\Books\ClaimCapture;
use App\Actions\Books\DeleteReview;
use App\Actions\Books\MarkLostBooks;
use App\Actions\Books\RegisterBook;
use App\Actions\Books\ReleaseBook;
use App\Actions\Books\ReviewBook;
use App\Actions\Moderation\HideContent;
use App\Actions\Moderation\RestoreContent;
use App\Enums\Badge;
use App\Enums\JournalEntryType;
use App\Enums\Role;
use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Listeners\CheckBadges;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\UserBadge;
use App\Notifications\BadgeEarned;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Contracts\Queue\ShouldQueue;

/*
| Insignias (#269): se consiguen por lo que pasa con tus libros, nunca se pierden
| y avisan en la web. Sin el libro que la dio ni el día exacto (ADR-0010).
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lucia']);
    $this->marcos = User::factory()->create();
    $this->book = newBook($this->lucia);
});

function newBook(User $by): Book
{
    return app(RegisterBook::class)->register($by, ['title' => 'Rayuela', 'author' => 'Julio Cortázar']);
}

function releaseAt(Book $book, User $by, float $lat = 41.4036, float $lon = 2.1744, ?string $hint = null): void
{
    app(ReleaseBook::class)->release($by, $book->fresh(), ['latitude' => $lat, 'longitude' => $lon, 'place_name' => 'Un banco', 'hint' => $hint]);
}

function catchIt(Book $book, ?User $by, array $data = []): JournalEntry
{
    return app(CaptureBook::class)->capture($by, $book->fresh(), ['found' => 'none', 'outcome' => 'keep', ...$data]);
}

/** Lisboa: a algo más de 1.000 km en línea recta de Barcelona */
function inLisbon(): array
{
    return ['found' => 'point', 'found_latitude' => 38.7223, 'found_longitude' => -9.1393, 'found_place' => 'Alfama'];
}

function badges(User $user): array
{
    return $user->badges()->pluck('badge')->map(fn (Badge $b) => $b->value)->sort()->values()->all();
}

it('Primer vuelo: al liberar por primera vez, una sola vez', function () {
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, $this->lucia);
    releaseAt($this->book, $this->lucia);

    expect(badges($this->lucia))->toBe(['first_flight']);
    expect($this->lucia->notifications()->where('type', BadgeEarned::class)->count())->toBe(1);
});

it('Primera captura y Cazador: cuentan los libros de otros que capturas', function () {
    config(['zbooks.badges.hunter' => 2]);
    $other = newBook($this->lucia);
    releaseAt($this->book, $this->lucia);
    releaseAt($other, $this->lucia);

    catchIt($this->book, $this->marcos);
    expect(badges($this->marcos))->toBe(['first_catch']);

    catchIt($other, $this->marcos);
    expect(badges($this->marcos))->toBe(['first_catch', 'hunter']);
});

it('capturar un libro que registraste tú no cuenta como captura', function () {
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, $this->lucia);

    expect(badges($this->lucia))->toBe(['first_flight']);
});

it('Trotamundos y Maratón: los km de los libros que registraste', function () {
    config(['zbooks.badges.marathon' => 1500]);
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, $this->marcos, inLisbon());

    expect(badges($this->lucia))->toBe(['first_flight', 'globetrotter']);

    $other = newBook($this->lucia);
    releaseAt($other, $this->lucia);
    catchIt($other, $this->marcos, inLisbon());

    expect(badges($this->lucia))->toBe(['first_flight', 'globetrotter', 'marathon']);
});

it('Crítico: al llegar a las reseñas pedidas, y no se pierde al borrar una', function () {
    config(['zbooks.badges.critic' => 2]);
    $other = newBook($this->lucia);
    $review = app(ReviewBook::class)->review($this->lucia, $this->book, ['rating' => 5, 'body' => 'Se lee en dos órdenes.']);
    app(ReviewBook::class)->review($this->lucia, $other, ['rating' => 4, 'body' => 'Me gustó mucho.']);

    expect(badges($this->lucia))->toBe(['critic']);

    app(DeleteReview::class)->delete($review);

    expect(badges($this->lucia))->toBe(['critic']);
});

describe('Relevo', function () {
    beforeEach(function () {
        releaseAt($this->book, $this->lucia);
        catchIt($this->book, $this->marcos);
    });

    it('capturas y vuelves a liberar en menos de 30 días', function () {
        $this->travel(29)->days();
        releaseAt($this->book, $this->marcos);

        expect(badges($this->marcos))->toContain('relay');
    });

    it('pasados los 30 días, no', function () {
        $this->travel(31)->days();
        releaseAt($this->book, $this->marcos);

        expect(badges($this->marcos))->not->toContain('relay');
    });
});

it('Crítico: también al restaurar una reseña que la deja en el número', function () {
    config(['zbooks.badges.critic' => 2]);
    $moderator = User::factory()->withRole(Role::Moderator)->create();
    $review = app(ReviewBook::class)->review($this->lucia, $this->book, ['rating' => 5, 'body' => 'Se lee en dos órdenes.']);
    app(HideContent::class)->hide($moderator, $review);
    app(ReviewBook::class)->review($this->lucia, newBook($this->lucia), ['rating' => 4, 'body' => 'Me gustó mucho.']);
    expect(badges($this->lucia))->not->toContain('critic');

    app(RestoreContent::class)->restore($moderator, $review->fresh());

    expect(badges($this->lucia))->toContain('critic');
});

it('Rescatador: capturas un libro perdido', function () {
    releaseAt($this->book, $this->lucia);
    $this->travel(13)->months();
    app(MarkLostBooks::class)->markLost();

    // Una entrada borrada entre «Perdido» y la captura no cuenta
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Released])->delete();

    catchIt($this->book, $this->marcos);

    expect(badges($this->marcos))->toContain('rescuer');
});

it('Padrino: un libro tuyo llega a los lectores pedidos; un invitado cuenta al reclamar', function () {
    config(['zbooks.badges.godparent' => 2]);
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, $this->marcos, ['outcome' => 'left', 'left_latitude' => 41.41, 'left_longitude' => 2.17, 'left_place' => 'Otro banco']);
    $guest = catchIt($this->book, null);

    expect(badges($this->lucia))->not->toContain('godparent');

    app(ClaimCapture::class)->claim(User::factory()->create(), $guest);

    expect(badges($this->lucia))->toContain('godparent');
});

it('Vecino: los libros que liberas dentro de tu zona', function () {
    config(['zbooks.badges.neighbour' => 2]);
    $this->lucia->homeZone()->create(['kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.4036, 2.1744), 'radius_m' => 2000]);
    $other = newBook($this->lucia);
    $far = newBook($this->lucia);

    releaseAt($this->book, $this->lucia);
    releaseAt($far, $this->lucia, 38.7223, -9.1393);
    expect(badges($this->lucia))->not->toContain('neighbour');

    releaseAt($other, $this->lucia, 41.41, 2.17);
    expect(badges($this->lucia))->toContain('neighbour');
});

it('Vecino: con la zona apagada no cuenta', function () {
    config(['zbooks.badges.neighbour' => 1]);
    $this->lucia->homeZone()->create(['kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.4036, 2.1744), 'radius_m' => 2000, 'is_active' => false]);

    releaseAt($this->book, $this->lucia);

    expect(badges($this->lucia))->not->toContain('neighbour');
});

it('Cronista: las entradas del diario que escribes con texto', function () {
    config(['zbooks.badges.chronicler' => 2]);
    releaseAt($this->book, $this->lucia, hint: 'Debajo del banco.');
    catchIt($this->book, $this->marcos, ['comment' => 'Lo empiezo en el tren.']);
    releaseAt($this->book, $this->marcos);

    expect(badges($this->marcos))->not->toContain('chronicler');

    $other = newBook($this->lucia);
    releaseAt($other, $this->lucia);
    catchIt($other, $this->marcos, ['comment' => 'Qué buena pinta.']);

    expect(badges($this->marcos))->toContain('chronicler');
});

it('un invitado no consigue insignias', function () {
    releaseAt($this->book, $this->lucia);
    catchIt($this->book, null);

    expect(UserBadge::count())->toBe(1); // solo el Primer vuelo de Lucía
});

it('las insignias se comprueban en la cola', function () {
    expect(app(CheckBadges::class))->toBeInstanceOf(ShouldQueue::class);
});

describe('el aviso en la web', function () {
    it('sale al cargar la página siguiente, una vez', function () {
        releaseAt($this->book, $this->lucia);

        $this->actingAs($this->lucia)->get(route('home'))->assertSeeText('Has conseguido la insignia Primer vuelo.');
        $this->actingAs($this->lucia)->get(route('home'))->assertDontSeeText('Has conseguido');
    });

    it('con varias a la vez, las nombra todas', function () {
        releaseAt($this->book, $this->lucia);
        catchIt($this->book, $this->marcos, inLisbon());

        $this->actingAs($this->lucia)->get(route('home'))->assertSeeText('Has conseguido las insignias Primer vuelo y Trotamundos.');
    });
});
