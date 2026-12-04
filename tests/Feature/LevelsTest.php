<?php

use App\Actions\Gamification\RecordPoints;
use App\Enums\Level;
use App\Enums\PointAction;
use App\Models\Book;
use App\Models\User;
use App\Notifications\LevelReached;
use Illuminate\Support\Facades\DB;

/*
| Niveles (#268): suben con los puntos y, una vez conseguidos, no se pierden.
| Al subir, un aviso en la web la próxima vez que se carga una página.
*/

beforeEach(function () {
    $this->user = User::factory()->create(['username' => 'lucia']);
    $this->book = Book::factory()->create(['registered_by' => $this->user->id]);
});

/** Puntos a mano en el libro de cuentas, como los apuntaría la cola */
function earn(User $user, int $points, string $key): void
{
    app(RecordPoints::class)->record($user->id, PointAction::BookReleased, test()->book, $key, $points);
}

it('cada nivel tiene su umbral en la configuración', function (int $points, Level $level) {
    expect(Level::for($points))->toBe($level);
})->with([
    [0, Level::Reader],
    [14, Level::Reader],
    [15, Level::RegularReader],
    [50, Level::Liberator],
    [119, Level::Liberator],
    [120, Level::BookHunter],
    [250, Level::Librarian],
    [500, Level::GlobalLibrarian],
    [9000, Level::GlobalLibrarian],
]);

it('los umbrales de la configuración suben en el orden de los niveles', function () {
    $thresholds = array_map(fn (Level $level) => $level->threshold(), Level::cases());
    $sorted = $thresholds;
    sort($sorted);

    expect($thresholds)->toBe($sorted)->and(array_unique($thresholds))->toHaveCount(count($thresholds));
});

it('al migrar, quien ya tenía puntos empieza en su nivel, sin aviso', function () {
    $migration = require database_path('migrations/2026_12_07_100001_add_level_to_users_table.php');
    $migration->down();
    DB::table('users')->where('id', $this->user->id)->update(['points_total' => 60]);

    $migration->up();

    expect($this->user->fresh()->level)->toBe(Level::Liberator)
        ->and($this->user->notifications()->count())->toBe(0);
});

it('se empieza como Lector', function () {
    expect($this->user->fresh()->level)->toBe(Level::Reader);
});

it('al llegar al umbral sube de nivel y le avisa', function () {
    earn($this->user, 49, 'a');
    expect($this->user->fresh()->level)->toBe(Level::RegularReader);

    earn($this->user, 1, 'b');

    expect($this->user->fresh()->level)->toBe(Level::Liberator)
        ->and($this->user->notifications()->where('type', LevelReached::class)->pluck('data')->sortBy('level')->values()->all())
        ->toBe([['level' => 'liberator'], ['level' => 'regular_reader']]);
});

it('un nivel conseguido no se pierde aunque bajen los puntos, ni avisa otra vez al volver', function () {
    earn($this->user, 50, 'a');
    earn($this->user, -10, 'b');

    expect($this->user->fresh()->level)->toBe(Level::Liberator);

    earn($this->user, 10, 'c');

    expect($this->user->notifications()->count())->toBe(1);
});

it('si salta varios niveles de golpe, solo avisa del más alto', function () {
    earn($this->user, 130, 'a');

    expect($this->user->fresh()->level)->toBe(Level::BookHunter)
        ->and($this->user->notifications()->sole()->data)->toBe(['level' => 'book_hunter']);
});

it('los umbrales salen de la configuración', function () {
    config(['zbooks.levels.liberator' => 20]);
    earn($this->user, 20, 'a');

    expect($this->user->fresh()->level)->toBe(Level::Liberator);
});

describe('el aviso en la web', function () {
    it('sale la próxima vez que carga una página, con el enlace a su ficha, y solo una vez', function () {
        earn($this->user, 50, 'a');

        $this->actingAs($this->user)->get(route('home'))
            ->assertSeeText('Ahora eres Liberador.')
            ->assertSee(route('profile.show', 'lucia'), false);

        $this->actingAs($this->user)->get(route('home'))->assertDontSeeText('Ahora eres');
        expect($this->user->notifications()->count())->toBe(0);
    });

    it('sin subir de nivel no sale nada', function () {
        earn($this->user, 5, 'a');

        $this->actingAs($this->user)->get(route('home'))->assertDontSeeText('Ahora eres');
    });

    it('sin el email verificado no sale (no podría abrir su ficha) y espera a verificarlo', function () {
        $this->user->forceFill(['email_verified_at' => null])->save();
        earn($this->user, 50, 'a');

        $this->actingAs($this->user)->get(route('verification.notice'))->assertDontSeeText('Ahora eres');
        expect($this->user->notifications()->count())->toBe(1);
    });

    it('nadie ve el aviso de otro', function () {
        earn($this->user, 50, 'a');

        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSeeText('Ahora eres');
        expect($this->user->notifications()->count())->toBe(1);
    });
});
