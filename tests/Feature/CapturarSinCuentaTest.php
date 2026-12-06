<?php

use App\Actions\Books\CaptureBook;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Http\Antispam\GuestCaptureGuard;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/*
| Capturar sin cuenta (#131): como un invitado, con antispam sencillo
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lucia_libera']);
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'Rayuela']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => null, 'status' => BookStatus::Released]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->zbid = $this->book->code()->formatted();
});

/** Abierto hace 10 s: una persona, no un bot */
function startedSecondsAgo(int $seconds = 10): string
{
    test()->travel(-$seconds)->seconds();
    $token = GuestCaptureGuard::startedToken();
    test()->travelBack();

    return $token;
}

function captureAsGuest(array $data = []): TestResponse
{
    return test()->post(route('books.catch.store', test()->zbid), [
        'comment' => '¡Lo encontré en el tren camino a Girona!',
        'found' => 'none',
        'outcome' => 'keep',
        GuestCaptureGuard::STARTED => startedSecondsAgo(),
        GuestCaptureGuard::HONEYPOT => '',
        ...$data,
    ]);
}

it('la ficha y el formulario no piden cuenta', function () {
    $this->get('/b/'.$this->zbid)->assertSee(route('books.catch', $this->zbid), false);

    $this->get(route('books.catch', $this->zbid))
        ->assertOk()
        ->assertSeeText(['¡Lo has encontrado!', 'No hace falta registrarse', '¿Tienes cuenta?', 'Contarlo sin cuenta', 'saldrás como «un invitado»'])
        ->assertSee('name="'.GuestCaptureGuard::HONEYPOT.'"', false)
        ->assertSee('name="email"', false)
        // Ningún trozo de Blade se cuela en la página
        ->assertDontSee('$resultado', false)
        ->assertDontSee('$donde', false);
})->group('critico');

describe('capturar', function () {
    it('si se lo queda, el libro queda en manos de un lector, sin poseedor', function () {
        captureAsGuest()->assertRedirect(route('books.caught', $this->zbid));

        $book = $this->book->fresh();
        $entry = $book->journalEntries()->where('type', JournalEntryType::Caught)->first();

        expect($book->status)->toBe(BookStatus::Caught)
            ->and($book->current_holder_id)->toBeNull()
            ->and($entry->user_id)->toBeNull()
            ->and($entry->by_guest)->toBeTrue()
            ->and($entry->body)->toBe('¡Lo encontré en el tren camino a Girona!');
    })->group('critico');

    it('si ya lo ha dejado, el libro queda liberado con su punto, también como invitado', function () {
        captureAsGuest(['outcome' => 'left', 'left_place' => 'Biblioteca Carles Rahola', 'left_latitude' => '41.98', 'left_longitude' => '2.82']);

        $release = $this->book->journalEntries()->latest('id')->first();
        expect($this->book->fresh()->status)->toBe(BookStatus::Released)
            ->and($release->type)->toBe(JournalEntryType::Released)
            ->and($release->by_guest)->toBeTrue();
    });

    it('se puede capturar en cualquier estado, también uno en la estantería de alguien', function () {
        $this->book->forceFill(['status' => BookStatus::OnShelf, 'current_holder_id' => $this->lucia->id])->save();

        captureAsGuest()->assertRedirect();
        expect($this->book->fresh()->status)->toBe(BookStatus::Caught);
    });

    it('la confirmación invita a crear una cuenta', function () {
        captureAsGuest();
        $id = JournalEntry::where('by_guest', true)->value('id');

        $this->withSession(['captured' => $id])->get(route('books.caught', $this->zbid))
            ->assertOk()
            ->assertSeeText(['Gracias: su viaje sigue', 'Un invitado', '¿Te animas a liberar los tuyos?', 'Crear una cuenta'])
            ->assertDontSeeText(['Ir a Mis libros', 'Ya está en tu estantería']);
    });

    it('en el diario público sale como «un invitado»', function () {
        captureAsGuest();

        $this->get('/b/'.$this->zbid)->assertSeeText(['Capturado', 'Un invitado', 'En manos de un lector']);
    })->group('critico');

    it('una cuenta borrada sigue siendo «un usuario», no «un invitado»', function () {
        app()->setLocale('es');
        $entry = new JournalEntry(['user_id' => null, 'by_guest' => false]);

        expect($entry->authorFor(null))->toBe('Un usuario');
    })->group('critico');
});

describe('antispam', function () {
    it('el campo trampa relleno no guarda nada', function () {
        captureAsGuest([GuestCaptureGuard::HONEYPOT => 'https://spam.example'])->assertSessionHasErrors('book');

        expect(JournalEntry::where('type', JournalEntryType::Caught)->count())->toBe(0);
    })->group('critico');

    it('enviar demasiado rápido, o sin la marca de tiempo, no guarda nada', function (?string $token) {
        captureAsGuest([GuestCaptureGuard::STARTED => $token])->assertSessionHasErrors('book');

        expect(JournalEntry::where('type', JournalEntryType::Caught)->count())->toBe(0);
    })->with([
        'en 1 segundo' => fn () => startedSecondsAgo(1),
        'sin marca' => [null],
        'marca falsa' => ['no-es-cifrado'],
    ])->group('critico');

    it('limita las capturas de invitados por libro y hora', function () {
        foreach (range(1, GuestCaptureGuard::PER_BOOK_PER_HOUR) as $_) {
            captureAsGuest()->assertRedirect();
        }

        captureAsGuest()->assertTooManyRequests();
        expect(JournalEntry::where('type', JournalEntryType::Caught)->count())->toBe(GuestCaptureGuard::PER_BOOK_PER_HOUR);
    })->group('critico');

    it('el intento se reserva al comprobar: capturas a la vez no se pasan del máximo (#205)', function () {
        // Como si llegaran juntas: ninguna ha terminado de guardarse cuando llega la siguiente
        $request = Request::create('/', 'POST', [GuestCaptureGuard::STARTED => startedSecondsAgo()]);
        $guard = app(GuestCaptureGuard::class);
        foreach (range(1, GuestCaptureGuard::PER_BOOK_PER_HOUR) as $_) {
            $guard->check($request, $this->book);
        }

        expect(fn () => $guard->check($request, $this->book))->toThrow(TooManyRequestsHttpException::class);
    });

    it('una captura que falla no gasta un intento del libro (#205)', function () {
        // La base de datos falla al guardar: el antispam ya ha dejado pasar, pero no hay captura
        $this->mock(CaptureBook::class)->shouldReceive('capture')
            ->times(GuestCaptureGuard::PER_BOOK_PER_HOUR)->andThrow(new RuntimeException('Base de datos caída'));
        foreach (range(1, GuestCaptureGuard::PER_BOOK_PER_HOUR) as $_) {
            captureAsGuest()->assertServerError();
        }

        // Ya bien: solo cuentan las capturas que se guardan
        $this->app->forgetInstance(CaptureBook::class);
        captureAsGuest()->assertRedirect();
        expect(JournalEntry::where('type', JournalEntryType::Caught)->count())->toBe(1);
    });

    it('limita los envíos por IP', function () {
        RateLimiter::clear('guest-capture:'.$this->book->id);

        foreach (range(1, 10) as $_) {
            $this->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep']);
        }

        $this->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep'])->assertTooManyRequests();
    });

    it('con sesión no hace falta pasar el antispam de invitados', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep'])
            ->assertRedirect(route('books.caught', $this->zbid));
    });
});
