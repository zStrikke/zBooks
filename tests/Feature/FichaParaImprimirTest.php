<?php

use App\Enums\Badge;
use App\Enums\Gender;
use App\Enums\Level;
use App\Models\User;

/*
| Descargar la ficha de socio para imprimir (#293, diseño v0.7.x): una A4 apaisada con las
| dos caras a tamaño tarjeta, para recortar y doblar. El PDF lo hace el navegador, como la
| etiqueta del libro (ADR-0016). Solo la tuya: la ruta no lleva nombre de usuario.
*/

beforeEach(function () {
    $this->lucia = User::factory()->create(['username' => 'lectora_secreta', 'gender' => Gender::Female, 'level' => Level::Liberator, 'bio' => 'Leo en el tren.']);
    $this->lucia->badges()->create(['badge' => Badge::Godparent, 'earned_at' => now()]);
});

it('la hoja tiene las dos caras, en A4 apaisada, con las instrucciones', function () {
    $this->actingAs($this->lucia)->get(route('account.card'))
        ->assertOk()
        ->assertSee('size: A4 landscape', false)
        ->assertSee('print-color-adjust', false)
        ->assertSeeText(['lectora_secreta', 'Liberadora · nivel 3', 'Leo en el tren.', 'Registro de insignias', 'Madrina', 'Cómo imprimirla'])
        ->assertDontSeeText('en la vitrina');
});

it('el reverso enseña las 5 últimas insignias y no habla de la vitrina', function () {
    foreach ([Badge::FirstFlight, Badge::FirstCatch, Badge::Relay, Badge::Hunter, Badge::Critic] as $i => $badge) {
        $this->lucia->badges()->create(['badge' => $badge, 'earned_at' => now()->subMonths(6 - $i)]);
    }

    $html = (string) $this->actingAs($this->lucia)->get(route('account.card'))->getContent();
    preg_match_all('/<li class="([^"]*)">/', $html, $rows);

    expect($html)->not->toContain('en la vitrina')
        ->and($rows[1])->toHaveCount(6)
        ->and(collect($rows[1])->filter(fn (string $class) => str_contains($class, '@max-xl:hidden')))->toHaveCount(1);
});

it('«Volver» lleva a la página de donde vienes', function () {
    $this->actingAs($this->lucia)->get(route('account.card'))->assertSee(route('profile.show', 'lectora_secreta'), false);
    $this->actingAs($this->lucia)->get(route('account.card', ['desde' => 'cuenta']))->assertSeeText('Volver a Mi cuenta');
});

it('pide sesión y email verificado', function () {
    $this->get(route('account.card'))->assertRedirect('/login');
    $this->actingAs(User::factory()->unverified()->create())->get(route('account.card'))->assertRedirect(route('verification.notice'));
});

it('el botón sale en tu perfil y en Mi cuenta', function () {
    $this->actingAs($this->lucia)->get('/u/lectora_secreta')->assertSee(route('account.card'), false)->assertSeeText('Descargar para imprimir');
    $this->actingAs($this->lucia)->get('/account')->assertSee(route('account.card', ['desde' => 'cuenta']), false);
});

it('en el perfil de otra persona no sale el botón', function () {
    expect(profileSeenByOther($this->lucia))->not->toContain(route('account.card'));
});
