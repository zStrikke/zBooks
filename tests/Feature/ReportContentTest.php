<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ContentHidden;
use App\Settings\ModerationSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
| Reportar contenido (#223, ADR-0021): una reseña, un comentario del diario o la nota
| del libro. Miembros verificados, uno por persona y contenido, nunca lo propio. Al
| llegar al umbral se oculta solo y se avisa al autor. Quién reporta no se ve nunca.
*/

beforeEach(function () {
    Notification::fake();
    $this->author = User::factory()->create();
    $this->book = Book::factory()->create([
        'registered_by' => $this->author->id, 'current_holder_id' => null,
        'status' => BookStatus::Released, 'note' => 'Para quien necesite perderse un rato.',
    ]);
    $this->review = Review::factory()->for($this->book)->create([
        'user_id' => $this->author->id, 'body' => 'Bonito, pero se me hizo largo. La letra es muy pequeña.',
    ]);
    $this->entry = $this->book->journalEntries()->create([
        'user_id' => $this->author->id, 'type' => JournalEntryType::Released, 'body' => 'Lo dejo junto a las taquillas, ¡buen viaje!',
    ]);
    $this->public = route('books.public.show', $this->book->public_id);
});

/** $user reporta el contenido $type/$id con el motivo dado */
function reportContent(User $user, string $type, int|string $id, string $reason = 'spam'): TestResponse
{
    return test()->actingAs($user)->from(test()->public)
        ->post(route('reports.store', ['type' => $type, 'id' => $id]), ['reason' => $reason]);
}

/** Lo reportan $count miembros distintos */
function reportedBy(int $count, string $type, int|string $id): void
{
    foreach (range(1, $count) as $_) {
        reportContent(User::factory()->create(), $type, $id)->assertRedirect();
    }
}

it('un miembro verificado reporta una reseña con su motivo; en la ficha no se ve quién', function () {
    $reporter = User::factory()->create(['username' => 'reporta_lee']);

    reportContent($reporter, 'review', $this->review->id, 'offensive')->assertRedirect($this->public.'#review-'.$this->review->id);

    expect(Report::sole())
        ->user_id->toBe($reporter->id)
        ->reason->value->toBe('offensive')
        ->reportable->is($this->review)->toBeTrue();
    $this->actingAs(User::factory()->create())->get($this->public)->assertDontSee('reporta_lee');
});

it('se reportan también los comentarios del diario y la nota del libro', function () {
    $reporter = User::factory()->create();

    reportContent($reporter, 'entry', $this->entry->id)->assertRedirect();
    reportContent($reporter, 'note', $this->book->public_id)->assertRedirect();

    expect(Report::pluck('reportable_type')->all())->toEqualCanonicalizing(['journal_entry', 'book']);
});

it('sin sesión o sin verificar el email, no se reporta', function () {
    $this->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'spam'])->assertRedirect('/login');
    reportContent(User::factory()->unverified()->create(), 'review', $this->review->id)->assertRedirect(route('verification.notice'));

    expect(Report::count())->toBe(0);
});

it('nunca se reporta lo propio', function (string $type) {
    $id = $type === 'note' ? $this->book->public_id : ($type === 'review' ? $this->review->id : $this->entry->id);

    reportContent($this->author, $type, $id)->assertForbidden();

    expect(Report::count())->toBe(0);
})->with(['review', 'entry', 'note']);

it('un reporte por persona y contenido: repetir solo cambia el motivo', function () {
    $reporter = User::factory()->create();

    reportContent($reporter, 'review', $this->review->id, 'spam');
    reportContent($reporter, 'review', $this->review->id, 'other');

    expect(Report::sole()->reason->value)->toBe('other');
});

it('valida el motivo y que el contenido exista', function () {
    $reporter = User::factory()->create();

    reportContent($reporter, 'review', $this->review->id, 'me-aburre')->assertSessionHasErrors('reason');
    reportContent($reporter, 'review', 999999)->assertNotFound();
    reportContent($reporter, 'note', Book::factory()->create(['note' => null])->public_id)->assertNotFound();
    reportContent($reporter, 'entry', $this->book->journalEntries()->create(['user_id' => null, 'by_guest' => true, 'type' => JournalEntryType::Caught])->id)->assertNotFound();

    expect(Report::count())->toBe(0);
});

it('al llegar al umbral, la reseña se oculta sola, deja de contar en la media y se avisa al autor', function () {
    reportedBy(3, 'review', $this->review->id);

    expect($this->review->refresh()->hidden_at)->not->toBeNull();
    $this->get($this->public)
        ->assertSee('Reseña oculta por acumulación de reportes')
        ->assertDontSee('Bonito, pero se me hizo largo')
        ->assertSee('Aún no hay reseñas de esta obra.');
    Notification::assertSentTo($this->author, ContentHidden::class);
    Notification::assertSentTimes(ContentHidden::class, 1);
});

it('el comentario del diario y la nota también se ocultan al llegar al umbral', function () {
    reportedBy(3, 'entry', $this->entry->id);
    reportedBy(3, 'note', $this->book->public_id);

    $this->get($this->public)
        ->assertSee('Comentario oculto por acumulación de reportes')
        ->assertDontSee('Lo dejo junto a las taquillas')
        ->assertSee('Nota oculta por acumulación de reportes')
        ->assertDontSee('Para quien necesite perderse un rato.');
});

it('el umbral es el de la configuración del panel', function () {
    $settings = app(ModerationSettings::class);
    $settings->report_threshold = 2;
    $settings->save();

    reportedBy(2, 'review', $this->review->id);

    expect($this->review->refresh()->hidden_at)->not->toBeNull();
});

it('un reporte retirado deja de contar', function () {
    $sorry = User::factory()->create();
    reportContent($sorry, 'review', $this->review->id);
    reportedBy(1, 'review', $this->review->id);

    $this->actingAs($sorry)->from($this->public)
        ->delete(route('reports.destroy', ['type' => 'review', 'id' => $this->review->id]))
        ->assertRedirect();
    reportedBy(1, 'review', $this->review->id);

    expect($this->review->refresh()->hidden_at)->toBeNull()
        ->and(Report::withdrawn()->count())->toBe(1);
});

it('lo que restauró un moderador ya no se oculta solo', function () {
    $this->review->forceFill(['restored_at' => now()])->save();

    reportedBy(3, 'review', $this->review->id);

    expect($this->review->refresh()->hidden_at)->toBeNull();
    Notification::assertNothingSent();
});

it('a un invitado no se le avisa: su email no se guarda', function () {
    $guestEntry = $this->book->journalEntries()->create([
        'user_id' => null, 'by_guest' => true, 'type' => JournalEntryType::Caught, 'body' => '¡Lo encontré en el tren!',
    ]);

    reportedBy(3, 'entry', $guestEntry->id);

    expect($guestEntry->refresh()->hidden_at)->not->toBeNull();
    Notification::assertNothingSent();
});

it('los reportes se conservan aunque se borre el contenido', function () {
    reportedBy(2, 'review', $this->review->id);

    $this->review->delete();

    expect(Report::count())->toBe(2);
});

it('en la ficha, «Reportar» solo para miembros verificados que no son el autor, y «Retirar» si ya lo reportaste', function () {
    $this->get($this->public)->assertDontSee('Reportar esta reseña');
    $this->actingAs($this->author)->get($this->public)->assertDontSee('Reportar esta reseña');

    $reporter = User::factory()->create();
    $this->actingAs($reporter)->get($this->public)->assertSee('Reportar esta reseña');

    reportContent($reporter, 'review', $this->review->id);
    $this->actingAs($reporter)->get($this->public)->assertSee('Lo has reportado');
});

it('reportar desde la ficha pública no enseña el ZBID (#230)', function () {
    $html = strtolower((string) $this->actingAs(User::factory()->create())->get($this->public)->getContent());

    expect($html)->not->toContain(strtolower($this->book->zbid))
        ->not->toContain(strtolower($this->book->code()->formatted()));
});

it('el email al autor dice qué se ha ocultado y enlaza a la ficha pública, sin decir quién lo reportó ni el ZBID', function () {
    $this->book->work->update(['title' => 'La sombra del viento']);
    reportedBy(3, 'review', $this->review->id);

    Notification::assertSentTo($this->author, ContentHidden::class, function (ContentHidden $notification) {
        $mail = $notification->toMail($this->author);
        $text = implode(' ', [$mail->subject, ...$mail->introLines, ...$mail->outroLines]);

        return str_contains($text, 'Hemos ocultado tu reseña de «La sombra del viento».')
            && $mail->actionUrl === $this->public
            && ! str_contains(strtolower($text.$mail->actionUrl), strtolower($this->book->zbid))
            && Report::query()->pluck('user_id')->every(fn ($id) => ! str_contains($text, User::find($id)->username));
    });
});

it('quien tiene el libro ya no reescribe la nota (#291): sigue siendo de quien la escribió', function () {
    $holder = User::factory()->create();
    $this->book->forceFill(['current_holder_id' => $holder->id, 'status' => BookStatus::OnShelf])->save();
    $this->actingAs($holder)->patch(route('books.update', $this->book->code()->formatted()), [
        'condition' => 'good', 'note' => 'Una nota nueva, escrita por quien lo tiene ahora.',
    ])->assertSessionHasErrors('window');

    // Sigue siendo de quien lo registró: quien lo tiene ahora sí puede reportarla
    reportContent($this->author, 'note', $this->book->public_id)->assertForbidden();
    reportContent($holder, 'note', $this->book->public_id)->assertRedirect();
    expect($this->book->fresh()->note)->toBe('Para quien necesite perderse un rato.');
});

it('una nota oculta no sale en la etiqueta para imprimir ni en su vista previa', function () {
    $this->book->forceFill(['current_holder_id' => $this->author->id, 'status' => BookStatus::OnShelf])->save();
    reportedBy(3, 'note', $this->book->public_id);

    $this->actingAs($this->author)->get(route('books.label', $this->book->code()->formatted()))
        ->assertOk()->assertDontSee('Para quien necesite perderse un rato.');
    $this->actingAs($this->author)->get(route('books.show', $this->book->code()->formatted()))
        ->assertDontSee('Para quien necesite perderse un rato.');
});

it('un identificador público no sirve para reportar una reseña o un comentario', function () {
    // Empieza por el id de la reseña: convertido a número, sería ella
    reportContent(User::factory()->create(), 'review', str_pad((string) $this->review->id, 26, 'h'))->assertNotFound();

    expect(Report::count())->toBe(0);
});

it('quien hace llegar al umbral también ve que su reporte se ha enviado', function () {
    reportedBy(2, 'review', $this->review->id);

    $this->followingRedirects();
    reportContent(User::factory()->create(), 'review', $this->review->id)
        ->assertSee('Reseña oculta por acumulación de reportes')
        ->assertSee('Gracias: si lo reportan más personas, lo revisará un moderador.');
});

it('el aviso al autor no falla si el libro se borra antes de enviarlo', function () {
    reportedBy(3, 'review', $this->review->id);
    $this->book->delete();

    expect($this->review->fresh()->reportedBook()->is($this->book))->toBeTrue();
});

it('si el Referer es de otro sitio, reportar y retirar vuelven a la ficha pública (#339)', function () {
    $reporter = User::factory()->create();
    $back = $this->public.'#review-'.$this->review->id;

    $this->actingAs($reporter)->from('https://otro.example/trampa')
        ->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'spam'])
        ->assertRedirect($back);
    $this->actingAs($reporter)->from('https://otro.example/trampa')
        ->delete(route('reports.destroy', ['type' => 'review', 'id' => $this->review->id]))
        ->assertRedirect($back);
});

it('si el motivo no vale y el Referer es de otro sitio, tampoco sale de zBooks (#339)', function () {
    $this->actingAs(User::factory()->create())->from('https://otro.example/trampa')
        ->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'inventado'])
        ->assertSessionHasErrors('reason')
        ->assertRedirect($this->public.'#review-'.$this->review->id);
});

it('una página de zBooks que no es de ese libro tampoco vale: a su ficha pública (#339)', function (string $from) {
    $this->actingAs(User::factory()->create())->from($from)
        ->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'spam'])
        ->assertRedirect($this->public.'#review-'.$this->review->id);
})->with([
    'solo el dominio (Referrer-Policy: origin)' => fn () => url('/'),
    'otro libro' => fn () => route('books.public.show', Book::factory()->create()->public_id),
]);

it('desde una ficha de zBooks, vuelve a esa misma ficha, en el contenido (#339)', function () {
    $from = route('books.public.journey', $this->book->public_id);

    $this->actingAs(User::factory()->create())->from($from.'#algo')
        ->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'spam'])
        ->assertRedirect($from.'#review-'.$this->review->id);
});

it('desde la ficha por ZBID, vuelve a ella (#339)', function () {
    $from = route('books.show', $this->book->code()->formatted());

    $this->actingAs(User::factory()->create())->from($from)
        ->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'spam'])
        ->assertRedirect($from.'#review-'.$this->review->id);
});
