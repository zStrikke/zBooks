<?php

use App\Actions\Books\CaptureBook;
use App\Books\ClaimLinks;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Http\Antispam\GuestCaptureGuard;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\Work;
use App\Notifications\ClaimYourCatch;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
| Reclamar una captura hecha sin cuenta (#132): el email no se guarda; el enlace
| sirve una vez y caduca a los 30 días
*/

beforeEach(function () {
    Notification::fake();
    $this->lucia = User::factory()->create(['username' => 'lucia_libera']);
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'Rayuela']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => null, 'status' => BookStatus::Released]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->zbid = $this->book->code()->formatted();
});

/** Captura como invitado y devuelve el token que llegó por email */
function guestCaptureWithEmail(array $data = []): string
{
    test()->travel(-10)->seconds();
    $startedToken = GuestCaptureGuard::startedToken();
    test()->travelBack();

    test()->post(route('books.catch.store', test()->zbid), [
        'comment' => '¡En el tren!', 'found' => 'none', 'outcome' => 'keep',
        'email' => 'ana.invitada@ejemplo.test', 'started' => $startedToken, 'website' => '',
        ...$data,
    ])->assertRedirect()->assertSessionHas('claim_sent', true);

    $token = null;
    Notification::assertSentOnDemand(ClaimYourCatch::class, function (ClaimYourCatch $notice, array $channels, AnonymousNotifiable $a) use (&$token) {
        $token = $notice->token;

        return $a->routes['mail'] === 'ana.invitada@ejemplo.test';
    });

    return $token;
}

function claimCapture(User $user, string $token): TestResponse
{
    return test()->actingAs($user)->post(route('claims.claim', $token));
}

describe('el email', function () {
    it('se usa para enviar el enlace y no se guarda en ningún sitio', function () {
        guestCaptureWithEmail();

        $entry = JournalEntry::where('by_guest', true)->first();
        $inDatabase = collect(DB::select('select * from journal_entries'))->toJson().collect(DB::select('select email from users'))->toJson();

        expect($inDatabase)->not->toContain('ana.invitada@ejemplo.test')
            ->and($entry->claim_token_hash)->toHaveLength(64)
            ->and($entry->claim_expires_at->isFuture())->toBeTrue();
    })->group('critico');

    it('el token se guarda cifrado (hash), nunca tal cual', function () {
        $token = guestCaptureWithEmail();

        expect(JournalEntry::where('claim_token_hash', $token)->exists())->toBeFalse()
            ->and(JournalEntry::where('claim_token_hash', hash('sha256', $token))->exists())->toBeTrue();
    })->group('critico');

    it('sin email no se envía nada y la captura funciona igual', function () {
        test()->travel(-10)->seconds();
        $startedToken = GuestCaptureGuard::startedToken();
        test()->travelBack();

        $this->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep', 'started' => $startedToken, 'website' => ''])
            ->assertRedirect()->assertSessionHas('claim_sent', false);

        Notification::assertNothingSentTo(new AnonymousNotifiable);
        expect(JournalEntry::where('by_guest', true)->value('claim_token_hash'))->toBeNull();
    });

    it('un email mal escrito se rechaza', function () {
        test()->travel(-10)->seconds();
        $startedToken = GuestCaptureGuard::startedToken();
        test()->travelBack();

        $this->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep', 'email' => 'no-es-email', 'started' => $startedToken, 'website' => ''])
            ->assertSessionHasErrors('email');
    });

    it('el mensaje dice cómo quedársela y que el email no se ha guardado', function () {
        guestCaptureWithEmail();

        Notification::assertSentOnDemand(ClaimYourCatch::class, function (ClaimYourCatch $notice) {
            app()->setLocale('es');
            $text = html_entity_decode(strip_tags((string) $notice->toMail()->render()));

            return str_contains($text, 'Quedarme la captura') && str_contains($text, 'No hemos guardado tu email');
        });
    });
});

describe('el enlace', function () {
    it('sin sesión pide entrar o crear una cuenta, y recuerda volver aquí', function () {
        $token = guestCaptureWithEmail();

        $this->get(route('claims.show', $token))
            ->assertOk()
            ->assertSeeText(['Esta captura es tuya', 'Crear una cuenta', 'Ya tengo cuenta', '«¡En el tren!»'])
            ->assertSessionHas('url.intended', route('claims.show', $token));
    });

    it('al reclamarla, la entrada pasa al miembro y el libro a su estantería', function () {
        $token = guestCaptureWithEmail();
        $ana = User::factory()->create(['username' => 'ana_ya_socia']);

        claimCapture($ana, $token)->assertRedirect(route('books.show', $this->zbid))->assertSessionHas('notice', ['at' => 'book', 'text' => __('The catch is yours, and the book is on your shelf.')]);

        $entry = JournalEntry::where('type', JournalEntryType::Caught)->first();
        expect($entry->user_id)->toBe($ana->id)
            ->and($entry->by_guest)->toBeFalse()
            ->and($entry->claim_token_hash)->toBeNull()
            ->and($this->book->fresh()->status)->toBe(BookStatus::OnShelf)
            ->and($this->book->fresh()->current_holder_id)->toBe($ana->id);
    })->group('critico');

    it('sirve una sola vez', function () {
        $token = guestCaptureWithEmail();
        claimCapture(User::factory()->create(), $token);

        claimCapture(User::factory()->create(), $token)->assertNotFound();
        $this->get(route('claims.show', $token))->assertNotFound();
    })->group('critico');

    it('caduca a los 30 días', function () {
        $token = guestCaptureWithEmail();
        $this->travel(31)->days();

        $this->get(route('claims.show', $token))->assertOk()->assertSeeText('Este enlace ha caducado');
        claimCapture(User::factory()->create(), $token)->assertNotFound();
        expect(JournalEntry::where('type', JournalEntryType::Caught)->value('by_guest'))->toBeTrue();
    })->group('critico');

    it('un token falso no lleva a nada', function () {
        guestCaptureWithEmail();
        $fakeToken = str_repeat('a', 48);

        $this->get(route('claims.show', $fakeToken))->assertNotFound();
        claimCapture(User::factory()->create(), $fakeToken)->assertNotFound();
    })->group('critico');

    it('reclamarla pide sesión', function () {
        $token = guestCaptureWithEmail();

        $this->post(route('claims.claim', $token))->assertRedirect('/login');
    });
});

describe('el registro con el email puesto (#155)', function () {
    it('el enlace lleva el email cifrado, nunca en claro', function () {
        guestCaptureWithEmail();

        Notification::assertSentOnDemand(ClaimYourCatch::class, function (ClaimYourCatch $notice) {
            $url = $notice->toMail()->actionUrl;

            expect($url)->not->toContain('ana.invitada')->not->toContain(urlencode('ana.invitada@ejemplo.test'))
                ->and($url)->toContain('e=')
                ->and(ClaimLinks::emailFromLink($notice->sealedEmail))->toBe('ana.invitada@ejemplo.test');

            return true;
        });
    })->group('critico');

    it('«Crear una cuenta» pasa el email cifrado y el registro sale con él puesto, avisando de que no se guarda', function () {
        $token = guestCaptureWithEmail();
        $sealed = ClaimLinks::sealEmail('ana.invitada@ejemplo.test');

        $this->get(route('claims.show', ['token' => $token, 'e' => $sealed]))
            ->assertSee(e(route('register', ['e' => $sealed])), false);

        $this->get(route('register', ['e' => $sealed]))
            ->assertSee('value="ana.invitada@ejemplo.test"', false)
            ->assertSeeText('Lo hemos sacado del enlace que te enviamos; no lo guardamos');

        expect(session()->all())->not->toContain('ana.invitada@ejemplo.test');
    });

    it('un email cifrado falso o manipulado no rellena nada', function () {
        $this->get(route('register', ['e' => 'no-es-cifrado']))->assertSee('value=""', false)->assertDontSeeText('Lo hemos sacado del enlace');
        $this->get(route('register', ['e' => ClaimLinks::sealEmail('<script>')]))->assertDontSee('<script>', false);
    });
});

describe('solo mientras el libro siga en sus manos (decisión del PO)', function () {
    it('si alguien lo captura después, el enlace ya no sirve y nada cambia', function () {
        $token = guestCaptureWithEmail();
        $marcos = User::factory()->create();
        $this->actingAs($marcos)->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep']);
        $this->app['auth']->forgetGuards();

        $this->get(route('claims.show', $token))->assertOk()->assertSeeText(['El libro ya ha seguido su viaje', 'como «un invitado»'])->assertDontSeeText('Quedarme la captura');

        $ana = User::factory()->create();
        claimCapture($ana, $token)->assertRedirect(route('claims.show', $token));

        expect(JournalEntry::where('type', JournalEntryType::Caught)->oldest('id')->first()->by_guest)->toBeTrue()
            ->and($this->book->fresh()->current_holder_id)->toBe($marcos->id);
    })->group('critico');

    it('si ya lo ha dejado en otro sitio, no se pide ni se usa el email', function () {
        test()->travel(-10)->seconds();
        $startedToken = GuestCaptureGuard::startedToken();
        test()->travelBack();

        $this->post(route('books.catch.store', $this->zbid), [
            'found' => 'none', 'outcome' => 'left', 'left_place' => 'Biblioteca Carles Rahola', 'left_latitude' => '41.98', 'left_longitude' => '2.82',
            'email' => 'ana.invitada@ejemplo.test', 'started' => $startedToken, 'website' => '',
        ])->assertRedirect()->assertSessionHas('claim_sent', false);

        Notification::assertSentOnDemandTimes(ClaimYourCatch::class, 0);
        expect(JournalEntry::whereNotNull('claim_token_hash')->exists())->toBeFalse();
    })->group('critico');
});

describe('el enlace lo envía la captura, no la web (#195)', function () {
    it('a un invitado que se lo queda, aunque no pase por el formulario (como hará la API)', function () {
        $entry = app(CaptureBook::class)->capture(null, $this->book, [
            'found' => 'none', 'outcome' => 'keep', 'email' => 'ana.invitada@ejemplo.test',
        ]);

        expect($entry->claim_token_hash)->toHaveLength(64);
        Notification::assertSentOnDemand(ClaimYourCatch::class, fn ($notice, $channels, AnonymousNotifiable $a) => $a->routes['mail'] === 'ana.invitada@ejemplo.test');
    });

    it('a nadie más: ni a un miembro ni a un invitado que ya lo ha dejado', function (?string $who, string $outcome) {
        $user = $who === null ? null : User::factory()->create();
        $left = ['left_latitude' => 41.38, 'left_longitude' => 2.17, 'left_place' => 'Biblioteca'];

        $entry = app(CaptureBook::class)->capture($user, $this->book, [
            'found' => 'none', 'outcome' => $outcome, 'email' => 'ana.invitada@ejemplo.test',
            ...($outcome === 'left' ? $left : []),
        ]);

        expect($entry->claim_token_hash)->toBeNull();
        Notification::assertSentOnDemandTimes(ClaimYourCatch::class, 0);
    })->with([
        'un miembro que se lo queda' => ['miembro', 'keep'],
        'un invitado que ya lo ha dejado' => [null, 'left'],
    ]);

    it('por la web, un invitado que lo deja no recibe enlace aunque escriba su email', function () {
        test()->travel(-10)->seconds();
        $startedToken = GuestCaptureGuard::startedToken();
        test()->travelBack();

        $this->post(route('books.catch.store', $this->zbid), [
            'found' => 'none', 'outcome' => 'left', 'email' => 'ana.invitada@ejemplo.test',
            'left_latitude' => 41.38, 'left_longitude' => 2.17, 'left_place' => 'Biblioteca',
            'started' => $startedToken, 'website' => '',
        ])->assertRedirect()->assertSessionHas('claim_sent', false);

        Notification::assertSentOnDemandTimes(ClaimYourCatch::class, 0);
    });
});
