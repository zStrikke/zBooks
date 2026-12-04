<?php

use App\Actions\Books\ReviewBook;
use App\Actions\Likes\ToggleLike;
use App\Actions\Moderation\HideContent;
use App\Enums\Role;
use App\Events\LikeToggled;
use App\Livewire\LikeButton;
use App\Models\Like;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

/*
| «Me ha servido» en las reseñas y 👍 en los comentarios del diario (#271): solo
| miembros verificados, uno por persona, se puede quitar, sin puntos y sin decir quién.
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lucia']);
    $this->marcos = User::factory()->create();
    $this->book = newBook($this->lucia);
    $this->review = app(ReviewBook::class)->review($this->lucia, $this->book, ['rating' => 5, 'body' => 'Se lee en dos órdenes.']);
});

function like(User $user, $content): bool
{
    return app(ToggleLike::class)->toggle($user, $content);
}

describe('marcar y quitar', function () {
    it('marca y, al volver a pulsar, lo quita', function () {
        expect(like($this->marcos, $this->review))->toBeTrue()
            ->and($this->review->likes()->count())->toBe(1);

        expect(like($this->marcos, $this->review))->toBeFalse()
            ->and($this->review->likes()->count())->toBe(0);
    });

    it('uno por persona: la tabla no admite dos', function () {
        like($this->marcos, $this->review);

        expect(fn () => Like::create(['user_id' => $this->marcos->id, 'likeable_type' => 'review', 'likeable_id' => $this->review->id]))
            ->toThrow(UniqueConstraintViolationException::class);
    });

    it('un clic desde una pestaña vieja hace lo que enseña el botón, no lo contrario', function () {
        app(ToggleLike::class)->set($this->marcos, $this->review, true);

        expect(app(ToggleLike::class)->set($this->marcos, $this->review, true))->toBeTrue()
            ->and($this->review->likes()->count())->toBe(1);
    });

    it('el evento sale solo si cambia algo', function () {
        Event::fake([LikeToggled::class]);
        app(ToggleLike::class)->set($this->marcos, $this->review, true);
        app(ToggleLike::class)->set($this->marcos, $this->review, true);
        app(ToggleLike::class)->set($this->marcos, $this->review, false);
        app(ToggleLike::class)->set($this->marcos, $this->review, false);

        Event::assertDispatchedTimes(LikeToggled::class, 2);
    });

    it('lanza su evento tras el commit', function () {
        Event::fake([LikeToggled::class]);

        like($this->marcos, $this->review);

        Event::assertDispatched(LikeToggled::class, fn (LikeToggled $e) => $e->liked && $e->user->is($this->marcos));
    });

    it('no da puntos a nadie', function () {
        $before = PointTransaction::count();

        like($this->marcos, $this->review);

        expect(PointTransaction::count())->toBe($before);
    });

    it('un comentario del diario también', function () {
        releaseAt($this->book, $this->lucia, hint: 'Debajo del banco.');
        $entry = $this->book->journalEntries()->whereNotNull('body')->sole();

        expect(like($this->marcos, $entry))->toBeTrue()->and($entry->likes()->count())->toBe(1);
    });
});

describe('quién no puede', function () {
    it('sin el email verificado', function () {
        $unverified = User::factory()->unverified()->create();

        expect(fn () => like($unverified, $this->review))->toThrow(AuthorizationException::class);
    });

    it('su autor', function () {
        expect(fn () => like($this->lucia, $this->review))->toThrow(AuthorizationException::class);
    });

    it('en una reseña oculta o borrada', function () {
        $this->review->hide();
        expect(fn () => like($this->marcos, $this->review))->toThrow(AuthorizationException::class);

        $this->review->unhide();
        $this->review->delete();
        expect(fn () => like($this->marcos, $this->review))->toThrow(AuthorizationException::class);
    });

    it('en una entrada del diario sin comentario', function () {
        releaseAt($this->book, $this->lucia);
        $entry = $this->book->journalEntries()->latest('id')->first();

        expect(fn () => like($this->marcos, $entry))->toThrow(AuthorizationException::class);
    });
});

it('una reseña oculta conserva sus likes, aunque no se vean', function () {
    like($this->marcos, $this->review);
    $this->review->hide();

    expect($this->review->likes()->count())->toBe(1);
    $this->get(route('books.public.show', $this->book->public_id))->assertDontSeeText('Le ha servido');
});

describe('el botón', function () {
    beforeEach(fn () => app()->setLocale('es'));

    it('cambia sin recargar: marca, cuenta y lo quita', function () {
        $this->actingAs($this->marcos);

        Livewire::test(LikeButton::class, ['content' => $this->review, 'count' => 0, 'liked' => false])
            ->assertSeeText('Me ha servido · 0')
            ->call('toggle')
            ->assertSeeText('Te ha servido · 1')
            ->assertSet('liked', true)
            ->call('toggle')
            ->assertSeeText('Me ha servido · 0');
    });

    it('a quien no puede, no le deja (aunque fuerce la llamada)', function () {
        $this->actingAs($this->lucia);

        Livewire::test(LikeButton::class, ['content' => $this->review, 'count' => 0, 'liked' => false])
            ->call('toggle')
            ->assertForbidden();
    });
});

describe('en la ficha', function () {
    beforeEach(function () {
        like($this->marcos, $this->review);
        like(User::factory()->create(), $this->review);
    });

    it('otro miembro ve el botón con el número, nunca quién', function () {
        $this->actingAs(User::factory()->create())->get(route('books.public.show', $this->book->public_id))
            ->assertSeeText('Me ha servido · 2')
            ->assertDontSeeText($this->marcos->username)
            ->assertSeeText('Solo se ve cuántas personas lo han marcado, nunca quiénes.');
    });

    it('quien ya la marcó lo ve marcado', function () {
        $this->actingAs($this->marcos)->get(route('books.public.show', $this->book->public_id))
            ->assertSeeText('Te ha servido · 2');
    });

    it('su autor ve a cuántos les ha servido, sin botón', function () {
        $this->actingAs($this->lucia)->get(route('books.public.show', $this->book->public_id))
            ->assertSeeText('Le ha servido a 2 personas')
            ->assertDontSeeText('Me ha servido');
    });

    it('sin sesión, solo el número', function () {
        $this->get(route('books.public.show', $this->book->public_id))
            ->assertSeeText('Le ha servido a 2 personas')
            ->assertDontSeeText('Me ha servido');
    });
});

it('a otra persona no le dice a cuántos han ayudado sus reseñas: delataría quién las escribió', function () {
    like($this->marcos, $this->review);

    expect(profileSeenByOther($this->lucia))->not->toContain('han ayudado');
});

it('el botón no deja pulsar más de 30 veces por minuto', function () {
    app()->setLocale('es');
    $this->actingAs($this->marcos);
    $button = Livewire::test(LikeButton::class, ['content' => $this->review, 'count' => 0, 'liked' => false]);
    foreach (range(1, 30) as $i) {
        $button->call('toggle');
    }

    $button->call('toggle')->assertStatus(429);
});

it('el perfil dice a cuántas personas han ayudado tus reseñas, sin las ocultas', function () {
    config(['zbooks.books.daily_limit' => 10]);
    $other = newBook($this->lucia);
    $second = app(ReviewBook::class)->review($this->lucia, $other, ['rating' => 4, 'body' => 'Me gustó mucho.']);
    $hidden = app(ReviewBook::class)->review($this->lucia, newBook($this->lucia), ['rating' => 3, 'body' => 'Regular.']);
    $ana = User::factory()->create();
    like($this->marcos, $this->review);
    like($this->marcos, $second); // la misma persona cuenta una vez
    like($ana, $second);
    like(User::factory()->create(), $hidden);
    app(HideContent::class)->hide(User::factory()->withRole(Role::Moderator)->create(), $hidden);

    $this->actingAs($this->lucia)->get(route('profile.show', 'lucia'))
        ->assertSeeText('Tus reseñas han ayudado a 2 personas.');
});
