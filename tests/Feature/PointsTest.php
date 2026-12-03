<?php

use App\Actions\Books\CaptureBook;
use App\Actions\Books\ClaimCapture;
use App\Actions\Books\DeleteReview;
use App\Actions\Books\MarkLostBooks;
use App\Actions\Books\RegisterBook;
use App\Actions\Books\ReleaseBook;
use App\Actions\Books\RetireBook;
use App\Actions\Books\ReviewBook;
use App\Actions\Moderation\HideContent;
use App\Actions\Moderation\RestoreContent;
use App\Enums\Role;
use App\Events\BookCaught;
use App\Events\BookRegistered;
use App\Events\ReviewPublished;
use App\Events\ReviewRemoved;
use App\Events\ReviewRestored;
use App\Listeners\AwardPoints;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\PointTransaction;
use App\Models\Review;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/*
| Puntos (#267, ADR-0004): un libro de cuentas inmutable que llenan los listeners
| de los eventos de dominio. Lo importante va a quien hace circular el libro.
*/

beforeEach(function () {
    Notification::fake();
    $this->lucia = User::factory()->create();
    $this->marcos = User::factory()->create();
    $this->book = app(RegisterBook::class)->register($this->lucia, ['title' => 'Rayuela', 'author' => 'Julio Cortázar']);
});

function points(User $user): int
{
    $total = $user->fresh()->points_total;
    // El total cacheado siempre coincide con el libro de cuentas
    expect($total)->toBe((int) PointTransaction::where('user_id', $user->id)->sum('points'));

    return $total;
}

function released(Book $book, User $by): void
{
    app(ReleaseBook::class)->release($by, $book->fresh(), releaseData());
}

function caught(Book $book, ?User $by, array $data = []): JournalEntry
{
    return app(CaptureBook::class)->capture($by, $book->fresh(), captureData($data));
}

it('registrar da +1, sin límite diario de puntos', function () {
    app(RegisterBook::class)->register($this->lucia, ['title' => 'Ficciones', 'author' => 'Jorge Luis Borges']);
    app(RegisterBook::class)->register($this->lucia, ['title' => 'El túnel', 'author' => 'Ernesto Sabato']);

    expect(points($this->lucia))->toBe(3);
});

it('liberar da +3 una sola vez por ejemplar y persona', function () {
    released($this->book, $this->lucia);
    caught($this->book, $this->marcos);
    released($this->book, $this->marcos);
    caught($this->book, $this->lucia);
    released($this->book, $this->lucia);

    expect(points($this->lucia))->toBe(1 + 3 + 5)
        ->and(points($this->marcos))->toBe(2 + 3);
});

it('capturar da +2 a quien lo captura y +5 a quien lo registró, una vez por ejemplar', function () {
    released($this->book, $this->lucia);
    caught($this->book, $this->marcos);
    released($this->book, $this->marcos);
    caught($this->book, $this->marcos);

    expect(points($this->marcos))->toBe(2 + 3)
        ->and(points($this->lucia))->toBe(1 + 3 + 5);
});

it('cada lector distinto da a quien lo registró sus +5', function () {
    released($this->book, $this->lucia);
    caught($this->book, $this->marcos, ['outcome' => 'left', 'left_latitude' => 38.7223, 'left_longitude' => -9.1393, 'left_place' => 'Alfama']);
    caught($this->book, User::factory()->create());

    expect(points($this->lucia))->toBe(1 + 3 + 5 + 5);
});

it('capturar y dejarlo en otro sitio suma capturar y liberar', function () {
    released($this->book, $this->lucia);
    caught($this->book, $this->marcos, ['outcome' => 'left', 'left_latitude' => 38.7223, 'left_longitude' => -9.1393, 'left_place' => 'Alfama']);

    expect(points($this->marcos))->toBe(2 + 3);
});

it('capturar un libro que registraste tú no da puntos', function () {
    released($this->book, $this->lucia);
    caught($this->book, $this->lucia);

    expect(points($this->lucia))->toBe(1 + 3);
});

describe('invitados', function () {
    it('su captura no da puntos a nadie hasta que la reclama', function () {
        released($this->book, $this->lucia);
        $entry = caught($this->book, null);

        expect(points($this->lucia))->toBe(1 + 3);

        app(ClaimCapture::class)->claim($this->marcos, $entry);

        expect(points($this->marcos))->toBe(2)
            ->and(points($this->lucia))->toBe(1 + 3 + 5);
    });
});

describe('reseñas', function () {
    beforeEach(function () {
        $this->review = app(ReviewBook::class)->review($this->lucia, $this->book, ['rating' => 5, 'body' => 'Se puede leer en dos órdenes.']);
        $this->moderator = User::factory()->withRole(Role::Moderator)->create();
    });

    it('reseñar da +2', function () {
        expect(points($this->lucia))->toBe(1 + 2);
    });

    it('borrarla resta los 2 con una transacción negativa, sin tocar la anterior', function () {
        app(DeleteReview::class)->delete($this->review);

        expect(points($this->lucia))->toBe(1)
            ->and(PointTransaction::where('user_id', $this->lucia->id)->pluck('points')->all())->toBe([1, 2, -2]);
    });

    it('ocultarla resta 2, y si luego se borra no resta otra vez', function () {
        app(HideContent::class)->hide($this->moderator, $this->review);
        app(DeleteReview::class)->delete($this->review->fresh());

        expect(points($this->lucia))->toBe(1);
    });

    it('restaurarla devuelve los 2, y volver a ocultarla los resta otra vez', function () {
        app(HideContent::class)->hide($this->moderator, $this->review);
        app(RestoreContent::class)->restore($this->moderator, $this->review->fresh());

        expect(points($this->lucia))->toBe(1 + 2);

        app(HideContent::class)->hide($this->moderator, $this->review->fresh());

        expect(points($this->lucia))->toBe(1);
    });
});

describe('la cola fuera de orden o con reintentos', function () {
    beforeEach(function () {
        $this->review = Review::factory()->create(['book_id' => $this->book->id, 'user_id' => $this->lucia->id]);
        $this->listener = app(AwardPoints::class);
    });

    it('si la quitan antes de que se puntúe la publicación, no suma nada', function () {
        $this->review->hide();
        $this->listener->handleReviewRemoved(new ReviewRemoved($this->review));
        $this->listener->handleReviewPublished(new ReviewPublished($this->review));

        expect(points($this->lucia))->toBe(1);
    });

    it('oculta antes de que llegara la cola, al restaurarla suma sus 2', function () {
        $this->review->hide();
        $this->listener->handleReviewPublished(new ReviewPublished($this->review));
        $this->review->unhide();
        $this->listener->handleReviewRestored(new ReviewRestored($this->review));

        expect(points($this->lucia))->toBe(1 + 2);
    });

    it('un reintento de quitarla que llega tras restaurarla no resta', function () {
        $this->listener->handleReviewPublished(new ReviewPublished($this->review));
        $this->review->hide();
        $this->listener->handleReviewRemoved(new ReviewRemoved($this->review));
        $this->review->unhide();
        $this->listener->handleReviewRestored(new ReviewRestored($this->review));
        $this->listener->handleReviewRemoved(new ReviewRemoved($this->review));

        expect(points($this->lucia))->toBe(1 + 2);
    });

    it('si cambia lo que vale reseñar, quitarla y restaurarla mueve lo que dio', function () {
        $this->listener->handleReviewPublished(new ReviewPublished($this->review));
        config(['zbooks.points.review_published' => 3]);

        $this->review->hide();
        $this->listener->handleReviewRemoved(new ReviewRemoved($this->review));
        expect(points($this->lucia))->toBe(1);

        $this->review->unhide();
        $this->listener->handleReviewRestored(new ReviewRestored($this->review));
        expect(points($this->lucia))->toBe(1 + 2);
    });
});

describe('cuentas borradas', function () {
    it('si quien registró el libro ya no tiene cuenta, quien lo captura suma igual sus 2', function () {
        released($this->book, $this->lucia);
        $this->lucia->delete();

        caught($this->book, $this->marcos);

        expect(points($this->marcos))->toBe(2);
    });

    it('un evento de alguien que ya no tiene cuenta no falla', function () {
        $book = Book::factory()->create(['registered_by' => null, 'current_holder_id' => null]);
        $review = Review::factory()->create(['book_id' => $book->id, 'user_id' => null]);

        $before = PointTransaction::count();

        app(AwardPoints::class)->handleBookRegistered(new BookRegistered($book));
        app(AwardPoints::class)->handleReviewPublished(new ReviewPublished($review));

        expect(PointTransaction::count())->toBe($before);
    });
});

it('retirar un libro o que se pierda no resta nada', function () {
    app(RetireBook::class)->retire($this->lucia, $this->book->fresh());
    $other = app(RegisterBook::class)->register($this->lucia, ['title' => 'Ficciones', 'author' => 'Jorge Luis Borges']);
    released($other, $this->lucia);
    $this->travel(13)->months();
    app(MarkLostBooks::class)->markLost();

    expect(points($this->lucia))->toBe(1 + 1 + 3);
});

it('un reintento de la cola no duplica los puntos', function () {
    released($this->book, $this->lucia);
    $entry = caught($this->book, $this->marcos);

    app(AwardPoints::class)->handleBookCaught(new BookCaught($entry));
    app(AwardPoints::class)->handleBookCaught(new BookCaught($entry));

    expect(points($this->marcos))->toBe(2)
        ->and(points($this->lucia))->toBe(1 + 3 + 5);
});

it('los puntos se dan en la cola', function () {
    expect(new AwardPoints)->toBeInstanceOf(ShouldQueue::class);
});

it('el libro de cuentas no se edita ni se borra', function () {
    $transaction = PointTransaction::firstOrFail();

    expect(fn () => $transaction->update(['points' => 100]))->toThrow(LogicException::class)
        ->and(fn () => $transaction->delete())->toThrow(LogicException::class);
});

it('los valores salen de la configuración', function () {
    config(['zbooks.points.book_registered' => 10]);
    app(RegisterBook::class)->register($this->lucia, ['title' => 'Ficciones', 'author' => 'Jorge Luis Borges']);

    expect(points($this->lucia))->toBe(1 + 10);
});
