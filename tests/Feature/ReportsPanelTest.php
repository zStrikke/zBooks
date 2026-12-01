<?php

use App\Actions\Moderation\HideContent;
use App\Enums\BookStatus;
use App\Enums\Role;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Models\Book;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ContentHidden;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
| Reportes en el panel (#223, PR 2; ADR-0021): una fila por contenido reportado, con
| ocultar a mano, restaurar y descartar. Quién reporta solo lo ven los moderadores.
*/

beforeEach(function () {
    Notification::fake();
    $this->moderator = User::factory()->withRole(Role::Moderator)->create();
    $this->author = User::factory()->create();
    $this->book = Book::factory()->create(['current_holder_id' => null, 'status' => BookStatus::Released]);
    $this->review = Review::factory()->for($this->book)->create([
        'user_id' => $this->author->id, 'body' => 'Bonito, pero se me hizo largo. La letra es muy pequeña.',
    ]);
    $this->public = route('books.public.show', $this->book->public_id);
});

/** $count miembros reportan la reseña; devuelve el último reporte */
function reportReview(Review $review, int $count = 1, string $reason = 'spam'): Report
{
    foreach (range(1, $count) as $_) {
        $report = $review->reports()->create(['user_id' => User::factory()->create()->id, 'reason' => $reason]);
    }

    return $report;
}

it('un miembro sin rol de moderación no ve los reportes', function () {
    $this->actingAs(User::factory()->withRole(Role::Member)->create())->get('/admin/reports')->assertForbidden();
});

it('una fila por contenido, con cuántos reportes cuentan y su texto', function () {
    reportReview($this->review, 2);
    $other = reportReview(Review::factory()->for($this->book)->create());
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)
        ->assertCanSeeTableRecords([$this->review->reports()->latest('id')->first(), $other])
        ->assertCountTableRecords(2)
        ->assertSee('Bonito, pero se me hizo largo');
});

it('el moderador ve quién lo ha reportado y por qué', function () {
    $reporter = User::factory()->create(['username' => 'reporta_lee']);
    $report = $this->review->reports()->create(['user_id' => $reporter->id, 'reason' => 'personal_data']);

    $this->actingAs($this->moderator)->get("/admin/reports/{$report->id}")
        ->assertOk()
        ->assertSee('reporta_lee')
        ->assertSee('Enseña datos personales');
});

it('ocultar a mano: queda «oculta por un moderador», se cierran sus reportes y se avisa al autor', function () {
    $report = reportReview($this->review);
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)->callTableAction('hide', $report);

    expect($this->review->refresh())->hidden_at->not->toBeNull()->hidden_by_id->toBe($this->moderator->id)
        ->and($this->review->reports()->active()->count())->toBe(0);
    Notification::assertSentTo($this->author, ContentHidden::class, fn (ContentHidden $n) => $n->byModerator);
    $this->get($this->public)->assertSee('Reseña oculta por un moderador')->assertDontSee('Bonito, pero se me hizo largo');
});

it('restaurar: vuelve a verse, se cierran sus reportes y ya no se oculta solo', function () {
    $report = reportReview($this->review, 3);
    $this->review->hide();
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)->callTableAction('restore', $report);

    expect($this->review->refresh())->hidden_at->toBeNull()->restored_at->not->toBeNull()
        ->and($this->review->reports()->active()->count())->toBe(0);
    $this->get($this->public)->assertSee('Bonito, pero se me hizo largo');

    // Más reportes ya no la ocultan solos
    foreach (range(1, 3) as $_) {
        $this->actingAs(User::factory()->create())
            ->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'spam']);
    }
    expect($this->review->refresh()->hidden_at)->toBeNull();
});

it('descartar: sus reportes dejan de contar y el contenido no cambia; los nuevos vuelven a contar', function () {
    $report = reportReview($this->review, 2);
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)->callTableAction('dismiss', $report);

    expect($this->review->refresh())->hidden_at->toBeNull()->restored_at->toBeNull()
        ->and($this->review->reports()->active()->count())->toBe(0);

    // Dos reportes nuevos no llegan al umbral de 3: los descartados ya no cuentan
    foreach (range(1, 2) as $_) {
        $this->actingAs(User::factory()->create())
            ->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'spam']);
    }
    expect($this->review->refresh()->hidden_at)->toBeNull();
});

it('cada acción, solo cuando tiene sentido', function () {
    $report = reportReview($this->review);
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)
        ->assertTableActionVisible('hide', $report)
        ->assertTableActionVisible('dismiss', $report)
        ->assertTableActionHidden('restore', $report);

    $this->review->hide($this->moderator);
    Livewire::test(ListReports::class)
        ->assertTableActionHidden('hide', $report)
        ->assertTableActionHidden('dismiss', $report)
        ->assertTableActionVisible('restore', $report);
});

it('los reportes de un contenido borrado siguen en la lista', function () {
    $report = reportReview($this->review);
    $this->review->delete();
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)->assertCanSeeTableRecords([$report]);
    // Por HTTP, que pasa por el middleware del idioma
    $this->get('/admin/reports')->assertOk()->assertSee('Borrado');
});

it('solo modera quien puede moderar, también fuera del panel', function () {
    reportReview($this->review);

    expect(fn () => app(HideContent::class)->hide(User::factory()->create(), $this->review))
        ->toThrow(AuthorizationException::class);
});

it('quien tenía un reporte descartado puede volver a reportar, y cuenta', function () {
    $ana = User::factory()->create();
    $report = $this->review->reports()->create(['user_id' => $ana->id, 'reason' => 'spam']);
    $this->actingAs($this->moderator);
    Livewire::test(ListReports::class)->callTableAction('dismiss', $report);

    $this->actingAs($ana)->post(route('reports.store', ['type' => 'review', 'id' => $this->review->id]), ['reason' => 'offensive']);

    expect($this->review->reports()->active()->count())->toBe(1);
});

it('lo oculto por reportes se puede dejar oculto: pasa a «por un moderador» y se cierran sus reportes, sin otro email', function () {
    $report = reportReview($this->review, 3);
    $this->review->hide();
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)
        ->assertTableActionVisible('hide', $report)
        ->callTableAction('hide', $report);

    expect($this->review->refresh()->hidden_by_id)->toBe($this->moderator->id)
        ->and($this->review->reports()->active()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('los reportes pendientes de un contenido borrado se pueden descartar', function () {
    $report = reportReview($this->review, 2);
    $this->review->delete();
    $this->actingAs($this->moderator);

    Livewire::test(ListReports::class)
        ->assertTableActionHidden('hide', $report)
        ->callTableAction('dismiss', $report);

    expect($this->review->reports()->active()->count())->toBe(0);
});

it('un reporte nuevo no rompe la fila que ya estaba abierta', function () {
    $old = reportReview($this->review);
    reportReview($this->review);
    $this->actingAs($this->moderator);

    $this->get("/admin/reports/{$old->id}")->assertOk();
    Livewire::test(ListReports::class)->callTableAction('hide', $old);

    expect($this->review->refresh()->hidden_at)->not->toBeNull();
});

it('si el contenido se borra antes de confirmar, la acción no falla', function () {
    $report = reportReview($this->review);
    $this->actingAs($this->moderator);
    $list = Livewire::test(ListReports::class);

    // Filament vuelve a mirar el contenido antes de actuar: ya no se ofrece ocultarlo
    $this->review->delete();
    $list->assertTableActionHidden('hide', $report)->assertTableActionVisible('dismiss', $report);

    expect($this->review->refresh()->hidden_at)->toBeNull();
});
