<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Http\Antispam\GuestCaptureGuard;
use App\Models\Book;
use App\Models\User;
use App\Notifications\BookCaught;
use App\Notifications\ClaimYourCatch;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/*
| El ciclo entero de la v0.4.0 (#151), como lo haría una persona: la frase del MVP
| «registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura
| con el código…». Si este test falla, el ciclo está roto.
|
| Lucía registra y libera → un invitado lo captura y lo reclama al hacerse cuenta →
| lo vuelve a liberar → Marcos lo captura y lo deja en otro sitio.
*/

it('registrar, liberar, capturar sin cuenta, reclamar, liberar y capturar dejándolo', function () {
    Notification::fake();
    $lucia = User::factory()->create(['username' => 'lucia_registra', 'email' => 'lucia@ejemplo.test']);
    $marcos = User::factory()->create(['username' => 'marcos_lee', 'email' => 'marcos@ejemplo.test']);
    $withoutTimes = fn (string $html) => expect(html_entity_decode(strip_tags($html)))->not->toMatch('/\b([01]?\d|2[0-3]):[0-5]\d\b/');

    // 1. Lucía registra un libro y obtiene su ZBID
    $this->actingAs($lucia)->post('/books', ['title' => 'Rayuela', 'author' => 'Julio Cortázar', 'language' => 'es', 'condition' => 'good'])
        ->assertRedirect();
    $book = Book::sole();
    $zbid = $book->code()->formatted();
    $this->get('/c/'.$zbid)->assertRedirect('/b/'.$zbid);

    // 2. Lucía lo libera en un punto del mapa
    $this->post(route('books.release.store', $zbid), [
        'latitude' => '41.3879', 'longitude' => '2.1699', 'place_name' => 'Banco junto a la Cascada', 'hint' => 'Debajo del banco verde.',
    ])->assertRedirect();
    expect($book->fresh()->status)->toBe(BookStatus::Released);
    $this->get('/books')->assertSeeText(['De viaje', 'Liberado en Banco junto a la Cascada*']);

    // Cualquiera ve dónde está, pero no quién lo dejó
    $this->app['auth']->forgetGuards();
    $page = $this->get('/b/'.$zbid)->assertSeeText(['Liberado, esperando lector', 'Dónde está*', 'Debajo del banco verde'])->assertDontSee('lucia_registra');
    $withoutTimes($page->getContent());

    // 3. Un invitado lo encuentra, se lo queda y deja su email para reclamarlo
    $this->travel(-10)->seconds();
    $startedToken = GuestCaptureGuard::startedToken();
    $this->travelBack();
    $this->post(route('books.catch.store', $zbid), [
        'comment' => '¡En el tren camino a Girona!', 'found' => 'city', 'found_place' => 'Girona', 'found_latitude' => '41.98', 'found_longitude' => '2.82',
        'outcome' => 'keep', 'email' => 'ana.invitada@ejemplo.test', 'started' => $startedToken, 'website' => '',
    ])->assertRedirect(route('books.caught', $zbid));
    $this->get('/b/'.$zbid)->assertSeeText(['Un invitado', 'En manos de un lector', 'Girona']);

    // Lucía recibe el aviso (dónde, nunca quién) y el invitado, su enlace
    Notification::assertSentTo($lucia, BookCaught::class, fn (BookCaught $a) => str_contains((string) $a->toMail($lucia)->render(), 'Girona'));
    $token = null;
    Notification::assertSentOnDemand(ClaimYourCatch::class, function (ClaimYourCatch $notice, array $c, AnonymousNotifiable $a) use (&$token) {
        $token = $notice->token;

        return $a->routes['mail'] === 'ana.invitada@ejemplo.test';
    });

    // 4. El invitado se hace cuenta y reclama la captura: el libro pasa a su estantería
    $ana = User::factory()->create(['username' => 'ana_ya_socia', 'email' => 'ana@ejemplo.test']);
    $this->actingAs($ana)->post(route('claims.claim', $token))->assertRedirect('/b/'.$zbid);
    expect($book->fresh())->status->toBe(BookStatus::OnShelf)->current_holder_id->toBe($ana->id);
    $this->get('/b/'.$zbid)->assertSeeText(['Tú', 'Liberar']);

    // 5. Ana lo vuelve a liberar
    $this->post(route('books.release.store', $zbid), ['latitude' => '41.98', 'longitude' => '2.82', 'place_name' => 'Estación de Girona'])->assertRedirect();
    $this->get('/books')->assertSeeText(['De viaje', 'Liberado en Estación de Girona*']);

    // 6. Marcos lo captura y ya lo ha dejado en otro sitio
    $this->actingAs($marcos)->post(route('books.catch.store', $zbid), [
        'found' => 'none', 'outcome' => 'left', 'left_place' => 'Biblioteca Carles Rahola', 'left_latitude' => '41.983', 'left_longitude' => '2.824',
    ])->assertRedirect(route('books.caught', $zbid));
    expect($book->fresh()->status)->toBe(BookStatus::Released);
    Notification::assertSentTo([$lucia, $ana], BookCaught::class);
    Notification::assertNotSentTo($marcos, BookCaught::class);

    // El diario cuenta todo el viaje, en orden
    expect($book->journalEntries()->oldest('id')->pluck('type')->all())->toBe([
        JournalEntryType::Registered, JournalEntryType::Released, JournalEntryType::Caught,
        JournalEntryType::Released, JournalEntryType::Caught, JournalEntryType::Released,
    ]);

    // Y en público nadie sabe quién, ni a qué hora
    $this->app['auth']->forgetGuards();
    $page = $this->get('/b/'.$zbid)->assertSeeText(['Biblioteca Carles Rahola', 'Dónde está*']);
    foreach ([$lucia, $ana, $marcos] as $person) {
        $page->assertDontSee($person->username)->assertDontSee($person->email);
    }
    $withoutTimes($page->getContent());

    // Cada perfil cuenta lo suyo
    $this->actingAs($ana)->get('/u/ana_ya_socia')->assertSeeInOrder(['1', 'liberados', '1', 'capturados']);
    $this->actingAs($marcos)->get('/u/marcos_lee')->assertSeeInOrder(['1', 'liberados', '1', 'capturados']);
})->group('critico');
