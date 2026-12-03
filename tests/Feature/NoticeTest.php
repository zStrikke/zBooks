<?php

use App\Models\User;
use App\View\Components\Notice;

/*
| Avisos tras una acción (#276): el controlador manda la frase y dónde va, y la
| página la enseña con <x-notice at="…">. Si la página no tiene ese sitio, sale
| en la banda de arriba: nunca se pierde en silencio.
*/

beforeEach(function () {
    $this->user = User::factory()->create(['password' => 'contraseña-vieja']);
});

describe('el componente', function () {
    it('enseña el aviso en su sitio y no en la banda', function () {
        $response = $this->actingAs($this->user)
            ->withSession(Notice::at('profile', 'Hecho junto al formulario'))
            ->get(route('account'));

        seenOnce($response, 'Hecho junto al formulario')->assertDontSee('data-banner', false);
    });

    it('un aviso para un sitio que la página no tiene sale en la banda', function () {
        $this->withSession(Notice::at('nowhere', 'Aviso sin sitio'))
            ->get(route('home'))
            ->assertSee('data-banner', false)
            ->assertSeeText('Aviso sin sitio');
    });

    it('si Fortify también manda su frase, la banda enseña las dos', function () {
        $this->withSession(['status' => 'Tu email está verificado.', ...Notice::at('nowhere', 'Aviso sin sitio')])
            ->get(route('home'))
            ->assertSeeText(['Tu email está verificado.', 'Aviso sin sitio']);
    });

    it('sin aviso no pinta nada', function () {
        $this->actingAs($this->user)->get(route('account'))->assertDontSee('role="status" data-notice', false);
    });
});

describe('Mi cuenta', function () {
    beforeEach(function () {
        $this->actingAs($this->user)->from('/account');
    });

    it('confirma cada acción una sola vez, junto a su formulario', function (string $method, string $uri, array $data, string $text) {
        seenOnce($this->followingRedirects()->call($method, $uri, $data), $text)->assertDontSee('data-banner', false);
    })->with([
        'perfil' => ['PATCH', '/account/profile', ['bio' => 'Hola'], 'Perfil guardado'],
        'foto' => ['DELETE', '/account/avatar', [], 'Foto quitada'],
        'contraseña' => ['PUT', '/user/password', ['current_password' => 'contraseña-vieja', 'password' => 'una-contraseña-nueva', 'password_confirmation' => 'una-contraseña-nueva'], 'Contraseña cambiada'],
        'avisos' => ['PATCH', '/account/notices', ['notify_catches' => 1], 'Avisos guardados'],
        'zona guardada' => ['PUT', '/account/zone', ['latitude' => 41.40312, 'longitude' => 2.15667, 'radius_m' => 2500, 'source' => 'map'], 'Zona guardada'],
    ]);

    it('con una zona guardada, confirma una sola vez apagarla o quitarla', function (string $method, string $uri, array $data, string $text) {
        $this->put('/account/zone', ['latitude' => 41.40312, 'longitude' => 2.15667, 'radius_m' => 2500, 'source' => 'map']);

        seenOnce($this->followingRedirects()->call($method, $uri, $data), $text);
    })->with([
        'apagarla' => ['PATCH', '/account/zone/active', ['active' => 0], 'Zona apagada'],
        'quitarla' => ['DELETE', '/account/zone', [], 'Zona quitada'],
    ]);
});

it('apagar la zona desde el menú de usuario lo confirma en la banda', function () {
    $this->actingAs($this->user)->put('/account/zone', ['latitude' => 41.40312, 'longitude' => 2.15667, 'radius_m' => 2500, 'source' => 'map']);

    $this->from('/')->followingRedirects()
        ->patch('/account/zone/active', ['active' => 0])
        ->assertSeeText('Zona apagada');
});
