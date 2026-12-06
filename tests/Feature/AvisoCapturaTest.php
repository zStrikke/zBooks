<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Http\Antispam\GuestCaptureGuard;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use App\Notifications\BookCaught;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/*
| Aviso por email cuando capturan tu libro (#133): a quién sí, a quién no y qué dice
*/

beforeEach(function () {
    Notification::fake();
    $this->lucia = User::factory()->create(['username' => 'lucia_registra']);
    $this->ana = User::factory()->create(['username' => 'ana_libera']);
    $this->marcos = User::factory()->create(['username' => 'marcos_captura']);

    // Lucía lo registra; Ana lo tuvo y lo liberó
    $this->book = Book::factory()->for(Work::factory()->state(['title' => 'Rayuela']))
        ->create(['registered_by' => $this->lucia->id, 'current_holder_id' => null, 'status' => BookStatus::Released]);
    $this->book->journalEntries()->create(['user_id' => $this->lucia->id, 'type' => JournalEntryType::Registered]);
    $this->book->journalEntries()->create([
        'user_id' => $this->ana->id, 'type' => JournalEntryType::Released,
        'place_name' => 'Plaça del Sol', 'location' => Point::makeGeodetic(41.4, 2.15), 'location_kind' => LocationKind::Point,
    ]);
    $this->zbid = $this->book->code()->formatted();
});

function captureBy(?User $user, array $data = []): void
{
    $request = $user ? test()->actingAs($user) : test();
    $request->post(route('books.catch.store', test()->zbid), [
        'comment' => '¡Gracias por dejarlo!',
        'found' => 'city', 'found_place' => 'Girona', 'found_latitude' => '41.98', 'found_longitude' => '2.82',
        'outcome' => 'keep',
        ...$data,
    ])->assertRedirect();
}

it('avisa a quien lo registró y a quien lo liberó por última vez, nunca a quien lo captura', function () {
    captureBy($this->marcos);

    Notification::assertSentTo([$this->lucia, $this->ana], BookCaught::class);
    Notification::assertNotSentTo($this->marcos, BookCaught::class);
    Notification::assertSentTimes(BookCaught::class, 2);
})->group('critico');

it('también avisa a quien lo tenía en su estantería, sin repetir a nadie', function () {
    $this->book->forceFill(['status' => BookStatus::OnShelf, 'current_holder_id' => $this->lucia->id])->save();

    captureBy($this->marcos);

    Notification::assertSentToTimes($this->lucia, BookCaught::class, 1);
    Notification::assertSentTimes(BookCaught::class, 2);
});

it('si quien lo captura es quien lo registró, no se avisa a sí mismo', function () {
    captureBy($this->lucia);

    Notification::assertNotSentTo($this->lucia, BookCaught::class);
    Notification::assertSentTo($this->ana, BookCaught::class);
});

it('las capturas sin cuenta también avisan', function () {
    $this->travel(-10)->seconds();
    $token = GuestCaptureGuard::startedToken();
    $this->travelBack();

    captureBy(null, ['started' => $token, 'website' => '']);

    Notification::assertSentTo([$this->lucia, $this->ana], BookCaught::class);
});

it('quien apagó los avisos no recibe nada', function () {
    $this->ana->forceFill(['notify_catches' => false])->save();

    captureBy($this->marcos);

    Notification::assertNotSentTo($this->ana, BookCaught::class);
    Notification::assertSentTo($this->lucia, BookCaught::class);
})->group('critico');

it('el email dice dónde y el comentario, en su idioma, pero nunca quién', function () {
    captureBy($this->marcos, ['outcome' => 'left', 'left_place' => 'Biblioteca Carles Rahola', 'left_latitude' => '41.98', 'left_longitude' => '2.82']);

    Notification::assertSentTo($this->lucia, BookCaught::class, function (BookCaught $notice) {
        app()->setLocale($this->lucia->preferredLocale());
        $mail = $notice->toMail($this->lucia);
        $text = $mail->subject."\n".html_entity_decode(strip_tags((string) $mail->render()));

        expect($text)->toContain('Han encontrado «Rayuela»', 'en Girona', '«¡Gracias por dejarlo!»', 'Biblioteca Carles Rahola', 'Nunca te diremos quién')
            ->and($text)->not->toContain('marcos_captura')
            ->and($text)->not->toContain($this->marcos->email)
            ->and($mail->actionUrl)->toBe(route('books.show', $this->zbid));

        return true;
    });
})->group('critico');

it('va en cola y después de guardar la captura', function () {
    $notice = new BookCaught($this->book->journalEntries()->first());

    expect($notice)->toBeInstanceOf(ShouldQueue::class)
        ->and($notice->afterCommit)->toBeTrue();
});

describe('dejar de recibirlos', function () {
    it('el enlace firmado pide confirmar y, con el botón, los apaga sin iniciar sesión', function () {
        $url = BookCaught::unsubscribeUrl($this->ana);

        $this->get($url)->assertOk()->assertSeeText('¿Dejar de recibir los avisos de capturas?');
        expect($this->ana->fresh()->notify_catches)->toBeTrue();

        $this->post($url)->assertOk()->assertSeeText('Hecho: ya no recibirás estos avisos');
        expect($this->ana->fresh()->notify_catches)->toBeFalse();
    })->group('critico');

    it('un enlace manipulado o caducado no sirve', function () {
        $url = BookCaught::unsubscribeUrl($this->ana);

        $this->post(str_replace('/'.$this->ana->id.'?', '/'.$this->lucia->id.'?', $url))->assertForbidden();
        $this->travel(BookCaught::UNSUBSCRIBE_DAYS + 1)->days();
        $this->post($url)->assertForbidden();

        expect($this->ana->fresh()->notify_catches)->toBeTrue()->and($this->lucia->fresh()->notify_catches)->toBeTrue();
    })->group('critico');

    it('en Mi cuenta se vuelven a encender', function () {
        $this->ana->forceFill(['notify_catches' => false])->save();

        $this->actingAs($this->ana)->get('/account')
            ->assertSeeText(['Avisos por email', 'Cuando alguien encuentre uno de mis libros'])
            ->assertSee('id="notices"', false);
        // Vuelve a su sección de Mi cuenta: el ancla y el id tienen que coincidir
        $this->actingAs($this->ana)->patch(route('account.notices.update'), ['notify_catches' => '1'])
            ->assertRedirect(route('account').'#notices');

        expect($this->ana->fresh()->notify_catches)->toBeTrue();
    });
});

it('lo que escribe quien captura no se convierte en enlaces dentro del email', function () {
    captureBy($this->marcos, ['comment' => '[pulsa aquí](javascript:alert(1))']);

    Notification::assertSentTo($this->lucia, BookCaught::class, function (BookCaught $notice) {
        $html = (string) $notice->toMail($this->lucia)->render();

        expect($html)->not->toContain('href="javascript')->and($html)->toContain('pulsa aquí');

        return true;
    });
})->group('critico');
