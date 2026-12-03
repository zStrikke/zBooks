<?php

use App\Actions\Books\CaptureBook;
use App\Actions\Books\ClaimCapture;
use App\Actions\Books\DeleteReview;
use App\Actions\Books\RegisterBook;
use App\Actions\Books\ReleaseBook;
use App\Actions\Books\ReviewBook;
use App\Actions\Moderation\HideContent;
use App\Actions\Moderation\ReportContent;
use App\Actions\Moderation\RestoreContent;
use App\Enums\ReportReason;
use App\Enums\Role;
use App\Events\BookCaught;
use App\Events\BookRegistered;
use App\Events\BookReleased;
use App\Events\CaptureClaimed;
use App\Events\ReviewPublished;
use App\Events\ReviewRemoved;
use App\Events\ReviewRestored;
use App\Models\Book;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

/*
| Eventos de dominio (#266, ADR-0023): cada Action del ciclo y de las reseñas lanza
| el suyo, tras la transacción. Los efectos (puntos, insignias) irán en listeners.
*/

beforeEach(function () {
    Event::fake([BookRegistered::class, BookReleased::class, BookCaught::class, CaptureClaimed::class, ReviewPublished::class, ReviewRemoved::class, ReviewRestored::class]);
    Notification::fake();
    $this->lucia = User::factory()->create();
    $this->book = Book::factory()->create(['registered_by' => $this->lucia->id]);
});

function releaseData(): array
{
    return ['latitude' => 41.4036, 'longitude' => 2.1744, 'place_name' => 'Jardinets de Gràcia'];
}

function captureData(array $changes = []): array
{
    return ['found' => 'none', 'outcome' => 'keep', ...$changes];
}

it('registrar lanza BookRegistered con el ejemplar', function () {
    $book = app(RegisterBook::class)->register($this->lucia, ['title' => 'Rayuela', 'author' => 'Julio Cortázar']);

    Event::assertDispatched(BookRegistered::class, fn (BookRegistered $e) => $e->book->is($book));
});

it('liberar lanza BookReleased con su entrada del diario', function () {
    $entry = app(ReleaseBook::class)->release($this->lucia, $this->book, releaseData());

    Event::assertDispatched(BookReleased::class, fn (BookReleased $e) => $e->entry->is($entry));
});

it('si la Action no termina, no lanza nada', function () {
    $marcos = User::factory()->create();

    expect(fn () => app(ReleaseBook::class)->release($marcos, $this->book, releaseData()))->toThrow(AuthorizationException::class);

    Event::assertNotDispatched(BookReleased::class);
});

describe('capturar', function () {
    beforeEach(function () {
        app(ReleaseBook::class)->release($this->lucia, $this->book, releaseData());
        $this->marcos = User::factory()->create();
        // Lo que lance la liberación de arriba no cuenta en estos tests
        Event::fake([BookReleased::class, BookCaught::class, CaptureClaimed::class]);
    });

    it('un miembro que se lo queda lanza BookCaught, sin liberación', function () {
        $entry = app(CaptureBook::class)->capture($this->marcos, $this->book, captureData());

        Event::assertDispatched(BookCaught::class, fn (BookCaught $e) => $e->entry->is($entry) && ! $e->entry->by_guest);
        Event::assertNotDispatched(BookReleased::class);
    });

    it('si ya lo ha dejado en otro sitio, lanza también BookReleased con esa liberación', function () {
        app(CaptureBook::class)->capture($this->marcos, $this->book, captureData([
            'outcome' => 'left', 'left_latitude' => 38.7223, 'left_longitude' => -9.1393, 'left_place' => 'Alfama',
        ]));

        Event::assertDispatched(BookReleased::class, fn (BookReleased $e) => $e->entry->user_id === $this->marcos->id && $e->entry->place_name === 'Alfama');
    });

    it('un invitado también lanza BookCaught, marcado como invitado', function () {
        app(CaptureBook::class)->capture(null, $this->book, captureData());

        Event::assertDispatched(BookCaught::class, fn (BookCaught $e) => $e->entry->by_guest && $e->entry->user_id === null);
    });

    it('reclamar la captura de un invitado lanza CaptureClaimed', function () {
        $entry = app(CaptureBook::class)->capture(null, $this->book, captureData());

        expect(app(ClaimCapture::class)->claim($this->marcos, $entry))->toBeTrue();

        Event::assertDispatched(CaptureClaimed::class, fn (CaptureClaimed $e) => $e->entry->is($entry) && $e->entry->user_id === $this->marcos->id);
    });

    it('si el libro ya siguió su viaje, reclamar no lanza nada', function () {
        $entry = app(CaptureBook::class)->capture(null, $this->book, captureData());
        app(CaptureBook::class)->capture(User::factory()->create(), $this->book, captureData());

        expect(app(ClaimCapture::class)->claim($this->marcos, $entry))->toBeFalse();

        Event::assertNotDispatched(CaptureClaimed::class);
    });
});

describe('reseñas', function () {
    beforeEach(function () {
        $this->review = app(ReviewBook::class)->review($this->lucia, $this->book, ['rating' => 4, 'body' => 'Me atrapó desde la primera página.']);
    });

    it('reseñar lanza ReviewPublished', function () {
        Event::assertDispatched(ReviewPublished::class, fn (ReviewPublished $e) => $e->review->is($this->review));
    });

    it('borrarla dos veces a la vez solo lanza ReviewRemoved una', function () {
        app(DeleteReview::class)->delete($this->review);
        app(DeleteReview::class)->delete($this->review);

        Event::assertDispatchedTimes(ReviewRemoved::class, 1);
    });

    it('borrarla lanza ReviewRemoved', function () {
        app(DeleteReview::class)->delete($this->review);

        expect($this->review->fresh()->trashed())->toBeTrue();
        Event::assertDispatched(ReviewRemoved::class, fn (ReviewRemoved $e) => $e->review->is($this->review));
    });

    it('ocultarla un moderador lanza ReviewRemoved una sola vez', function () {
        $moderator = User::factory()->withRole(Role::Moderator)->create();

        app(HideContent::class)->hide($moderator, $this->review);
        app(HideContent::class)->hide($moderator, $this->review->fresh());

        Event::assertDispatchedTimes(ReviewRemoved::class, 1);
    });

    it('ocultarla por reportes lanza ReviewRemoved', function () {
        User::factory()->count(3)->create()->each(fn (User $user) => app(ReportContent::class)->report($user, $this->review, ReportReason::Spam));

        expect($this->review->fresh()->isHidden())->toBeTrue();
        Event::assertDispatchedTimes(ReviewRemoved::class, 1);
    });

    it('restaurarla lanza ReviewRestored, y solo si estaba oculta', function () {
        $moderator = User::factory()->withRole(Role::Moderator)->create();

        app(RestoreContent::class)->restore($moderator, $this->review);
        Event::assertNotDispatched(ReviewRestored::class);

        app(HideContent::class)->hide($moderator, $this->review);
        app(RestoreContent::class)->restore($moderator, $this->review->fresh());
        Event::assertDispatched(ReviewRestored::class, fn (ReviewRestored $e) => $e->review->is($this->review));
    });

    it('ocultar otra cosa que no es una reseña no lanza ReviewRemoved', function () {
        $moderator = User::factory()->withRole(Role::Moderator)->create();
        app(HideContent::class)->hide($moderator, $this->book);

        Event::assertNotDispatched(ReviewRemoved::class);
    });
});
