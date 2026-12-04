<?php

use App\Enums\Badge;
use App\Enums\Level;
use App\Models\User;
use App\Models\UserBadge;
use App\Users\LevelProgress;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

/*
| Perfil con la ficha de socio apaisada (#82): anverso con el nivel y la bio,
| reverso con el registro de insignias, «Tu nivel» y la vitrina. Las insignias,
| sin libro ni día (ADR-0010); los puntos, solo para su dueño.
*/

beforeEach(function () {
    $this->user = User::factory()->create(['username' => 'zStrikke', 'bio' => 'Leo en el tren.']);
    $this->user->forceFill(['points_total' => 62, 'level' => Level::Liberator])->save();
});

function earnBadge(User $user, Badge $badge, string $date): void
{
    UserBadge::create(['user_id' => $user->id, 'badge' => $badge, 'earned_at' => Carbon::parse($date)]);
}

function profile(): TestResponse
{
    return test()->actingAs(test()->user)->get('/u/zStrikke');
}

describe('la ficha', function () {
    it('el anverso lleva la foto, el nombre, el nivel, la bio, el número y la firma', function () {
        profile()
            ->assertSeeText(['Ficha de socio', 'zStrikke', 'Liberador · nivel 3', 'Leo en el tren.', 'Nº '.$this->user->memberNumber()])
            ->assertSee('font-signature', false);
    });

    it('el reverso es el registro de insignias, con el mes y sin el libro', function () {
        earnBadge($this->user, Badge::FirstFlight, '2026-10-12 18:30');
        earnBadge($this->user, Badge::Globetrotter, '2026-12-02 09:15');

        profile()
            ->assertSeeText('Registro de insignias')
            ->assertSeeInOrder(['oct. 2026', 'Primer vuelo', 'dic. 2026', 'Trotamundos'])
            ->assertDontSeeText('12 oct')
            ->assertDontSeeText('18:30');
    });

    it('sin insignias, el reverso lo dice', function () {
        profile()->assertSeeText('Aún no tienes insignias.');
    });

    it('gira con un botón; la cara oculta no la lee el lector de pantalla y sin animación si se pide', function () {
        profile()
            ->assertSeeText('Dar la vuelta: tus insignias')
            ->assertSee(":aria-hidden=\"flipped ? 'true' : 'false'\"", false)
            ->assertSee(":aria-hidden=\"flipped ? 'false' : 'true'\"", false)
            ->assertSee('motion-reduce:transition-none', false);
    });
});

describe('tu nivel', function () {
    it('enseña los puntos hacia el siguiente, el siguiente y la escalera', function () {
        profile()
            ->assertSeeText(['Tu nivel', '62 / 120 puntos', 'Siguiente: Cazador de libros'])
            ->assertSeeInOrder(['Lector', 'Lector habitual', 'Liberador', 'Cazador de libros', 'Bibliotecario', 'Bibliotecario global']);
    });

    it('en el nivel más alto no hay siguiente', function () {
        $this->user->forceFill(['points_total' => 640, 'level' => Level::GlobalLibrarian])->save();

        profile()->assertSeeText('Has llegado al nivel más alto.')->assertDontSeeText('Siguiente:');
    });

    it('la barra va de 0 a 100 aunque los puntos bajen de 0', function () {
        $this->user->forceFill(['points_total' => -5])->save();

        expect(LevelProgress::for($this->user->fresh())->percent)->toBe(0);
    });

    it('otra persona ve el nivel, pero nunca los puntos', function () {
        $html = profileSeenByOther($this->user);

        expect($html)->toContain('Liberador')->not->toContain('puntos');
    });
});

describe('la vitrina', function () {
    it('enseña solo las conseguidas, con el mes', function () {
        earnBadge($this->user, Badge::FirstFlight, '2026-10-12');
        earnBadge($this->user, Badge::Relay, '2026-11-20');

        profile()
            ->assertSeeText(['Insignias', '2 conseguidas', 'Primer vuelo', 'Relevo', 'nov. 2026'])
            ->assertDontSeeText('Rescatador');
    });

    it('sin ninguna, dice cómo llega la primera', function () {
        profile()->assertSeeText('La primera llega al liberar tu primer libro.');
    });
});

it('sigue enseñando lo que han provocado tus libros y la nota de privacidad', function () {
    profile()->assertSeeText(['Lo que han provocado tus libros', 'Solo tú ves tus puntos.']);
});
