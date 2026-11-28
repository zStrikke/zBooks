<?php

use App\Books\ClaimLinks;
use App\Books\GuestCaptureGuard;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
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
function capturaConEmail(array $datos = []): string
{
    test()->travel(-10)->seconds();
    $abierto = GuestCaptureGuard::startedToken();
    test()->travelBack();

    test()->post(route('books.catch.store', test()->zbid), [
        'comment' => '¡En el tren!', 'found' => 'none', 'outcome' => 'keep',
        'email' => 'ana.invitada@ejemplo.test', 'started' => $abierto, 'website' => '',
        ...$datos,
    ])->assertRedirect()->assertSessionHas('claim_sent', true);

    $token = null;
    Notification::assertSentOnDemand(ClaimYourCatch::class, function (ClaimYourCatch $aviso, array $canales, AnonymousNotifiable $a) use (&$token) {
        $token = $aviso->token;

        return $a->routes['mail'] === 'ana.invitada@ejemplo.test';
    });

    return $token;
}

function reclamar(User $user, string $token): TestResponse
{
    return test()->actingAs($user)->post(route('claims.claim', $token));
}

describe('el email', function () {
    it('se usa para enviar el enlace y no se guarda en ningún sitio', function () {
        capturaConEmail();

        $entrada = JournalEntry::where('by_guest', true)->first();
        $enLaBase = collect(DB::select('select * from journal_entries'))->toJson().collect(DB::select('select email from users'))->toJson();

        expect($enLaBase)->not->toContain('ana.invitada@ejemplo.test')
            ->and($entrada->claim_token_hash)->toHaveLength(64)
            ->and($entrada->claim_expires_at->isFuture())->toBeTrue();
    })->group('critico');

    it('el token se guarda cifrado (hash), nunca tal cual', function () {
        $token = capturaConEmail();

        expect(JournalEntry::where('claim_token_hash', $token)->exists())->toBeFalse()
            ->and(JournalEntry::where('claim_token_hash', hash('sha256', $token))->exists())->toBeTrue();
    })->group('critico');

    it('sin email no se envía nada y la captura funciona igual', function () {
        test()->travel(-10)->seconds();
        $abierto = GuestCaptureGuard::startedToken();
        test()->travelBack();

        $this->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep', 'started' => $abierto, 'website' => ''])
            ->assertRedirect()->assertSessionHas('claim_sent', false);

        Notification::assertNothingSentTo(new AnonymousNotifiable);
        expect(JournalEntry::where('by_guest', true)->value('claim_token_hash'))->toBeNull();
    });

    it('un email mal escrito se rechaza', function () {
        test()->travel(-10)->seconds();
        $abierto = GuestCaptureGuard::startedToken();
        test()->travelBack();

        $this->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep', 'email' => 'no-es-email', 'started' => $abierto, 'website' => ''])
            ->assertSessionHasErrors('email');
    });

    it('el mensaje dice cómo quedársela y que el email no se ha guardado', function () {
        capturaConEmail();

        Notification::assertSentOnDemand(ClaimYourCatch::class, function (ClaimYourCatch $aviso) {
            app()->setLocale('es');
            $texto = html_entity_decode(strip_tags((string) $aviso->toMail()->render()));

            return str_contains($texto, 'Quedarme la captura') && str_contains($texto, 'No hemos guardado tu email');
        });
    });
});

describe('el enlace', function () {
    it('sin sesión pide entrar o crear una cuenta, y recuerda volver aquí', function () {
        $token = capturaConEmail();

        $this->get(route('claims.show', $token))
            ->assertOk()
            ->assertSeeText(['Esta captura es tuya', 'Crear una cuenta', 'Ya tengo cuenta', '«¡En el tren!»'])
            ->assertSessionHas('url.intended', route('claims.show', $token));
    });

    it('al reclamarla, la entrada pasa al miembro y el libro a su estantería', function () {
        $token = capturaConEmail();
        $ana = User::factory()->create(['username' => 'ana_ya_socia']);

        reclamar($ana, $token)->assertRedirect(route('books.show', $this->zbid))->assertSessionHas('status', 'capture-claimed');

        $entrada = JournalEntry::where('type', JournalEntryType::Caught)->first();
        expect($entrada->user_id)->toBe($ana->id)
            ->and($entrada->by_guest)->toBeFalse()
            ->and($entrada->claim_token_hash)->toBeNull()
            ->and($this->book->fresh()->status)->toBe(BookStatus::OnShelf)
            ->and($this->book->fresh()->current_holder_id)->toBe($ana->id);
    })->group('critico');

    it('sirve una sola vez', function () {
        $token = capturaConEmail();
        reclamar(User::factory()->create(), $token);

        reclamar(User::factory()->create(), $token)->assertNotFound();
        $this->get(route('claims.show', $token))->assertNotFound();
    })->group('critico');

    it('caduca a los 30 días', function () {
        $token = capturaConEmail();
        $this->travel(31)->days();

        $this->get(route('claims.show', $token))->assertOk()->assertSeeText('Este enlace ha caducado');
        reclamar(User::factory()->create(), $token)->assertNotFound();
        expect(JournalEntry::where('type', JournalEntryType::Caught)->value('by_guest'))->toBeTrue();
    })->group('critico');

    it('un token falso no lleva a nada', function () {
        capturaConEmail();
        $falso = str_repeat('a', 48);

        $this->get(route('claims.show', $falso))->assertNotFound();
        reclamar(User::factory()->create(), $falso)->assertNotFound();
    })->group('critico');

    it('reclamarla pide sesión', function () {
        $token = capturaConEmail();

        $this->post(route('claims.claim', $token))->assertRedirect('/login');
    });
});

describe('el registro con el email puesto (#155)', function () {
    it('el enlace lleva el email cifrado, nunca en claro', function () {
        capturaConEmail();

        Notification::assertSentOnDemand(ClaimYourCatch::class, function (ClaimYourCatch $aviso) {
            $url = $aviso->toMail()->actionUrl;

            expect($url)->not->toContain('ana.invitada')->not->toContain(urlencode('ana.invitada@ejemplo.test'))
                ->and($url)->toContain('e=')
                ->and(ClaimLinks::emailFromLink($aviso->sealedEmail))->toBe('ana.invitada@ejemplo.test');

            return true;
        });
    })->group('critico');

    it('«Crear una cuenta» pasa el email cifrado y el registro sale con él puesto, avisando de que no se guarda', function () {
        $token = capturaConEmail();
        $sellado = ClaimLinks::sealEmail('ana.invitada@ejemplo.test');

        $this->get(route('claims.show', ['token' => $token, 'e' => $sellado]))
            ->assertSee(e(route('register', ['e' => $sellado])), false);

        $this->get(route('register', ['e' => $sellado]))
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
        $token = capturaConEmail();
        $marcos = User::factory()->create();
        $this->actingAs($marcos)->post(route('books.catch.store', $this->zbid), ['found' => 'none', 'outcome' => 'keep']);
        $this->app['auth']->forgetGuards();

        $this->get(route('claims.show', $token))->assertOk()->assertSeeText(['El libro ya ha seguido su viaje', 'como «un invitado»'])->assertDontSeeText('Quedarme la captura');

        $ana = User::factory()->create();
        reclamar($ana, $token)->assertRedirect(route('claims.show', $token));

        expect(JournalEntry::where('type', JournalEntryType::Caught)->oldest('id')->first()->by_guest)->toBeTrue()
            ->and($this->book->fresh()->current_holder_id)->toBe($marcos->id);
    })->group('critico');

    it('si ya lo ha dejado en otro sitio, no se pide ni se usa el email', function () {
        test()->travel(-10)->seconds();
        $abierto = GuestCaptureGuard::startedToken();
        test()->travelBack();

        $this->post(route('books.catch.store', $this->zbid), [
            'found' => 'none', 'outcome' => 'left', 'left_place' => 'Biblioteca Carles Rahola', 'left_latitude' => '41.98', 'left_longitude' => '2.82',
            'email' => 'ana.invitada@ejemplo.test', 'started' => $abierto, 'website' => '',
        ])->assertRedirect()->assertSessionHas('claim_sent', false);

        Notification::assertSentOnDemandTimes(ClaimYourCatch::class, 0);
        expect(JournalEntry::whereNotNull('claim_token_hash')->exists())->toBeFalse();
    })->group('critico');
});
