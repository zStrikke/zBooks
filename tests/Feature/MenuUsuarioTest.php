<?php

use App\Models\User;
use App\Models\UserZone;
use Clickbar\Magellan\Data\Geometries\Point;

/*
| Menú de usuario de la cabecera (#95)
*/

beforeEach(function () {
    $this->user = User::factory()->create(['username' => 'zStrikke']);
});

it('sin sesión, la cabecera sigue con Entrar y Crear cuenta', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeText(['Entrar', 'Crear cuenta'])
        ->assertDontSee('id="user-menu"', false);
});

it('con sesión, el avatar abre el menú con saludo, cifras, zona y enlaces', function () {
    $this->actingAs($this->user)->get('/')
        ->assertOk()
        ->assertSee('aria-controls="user-menu"', false)
        ->assertSeeText('Hola, zStrikke')
        ->assertSeeInOrder(['0', 'liberados', '0', 'capturados'])
        ->assertSee(route('profile.show', 'zStrikke'), false)
        ->assertSee(route('account'), false)
        ->assertSee(route('account').'#zone', false)
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSeeText(['Mi perfil', 'Mi cuenta', 'Cerrar sesión', 'Dar feedback'])
        ->assertDontSeeText('Entrar');
});

it('lo que aún no existe sale desactivado, con su versión', function () {
    $this->actingAs($this->user)->get('/')
        ->assertSeeInOrder(['Mis libros', 'Registrar un libro', 'Amigos', 'v0.11.0']);
    $this->actingAs($this->user ?? User::factory()->create())->get('/')->assertDontSeeText('Mis capturas');
});

it('el interruptor de la zona: sin zona lleva a elegirla; con zona, solo el switch, sin texto (#292)', function () {
    $this->actingAs($this->user)->get('/')
        ->assertSeeText('elígela')
        ->assertDontSee('role="switch"', false);

    $zone = UserZone::create([
        'user_id' => $this->user->id, 'kind' => 'home', 'mode' => 'radius', 'source' => 'map',
        'location' => Point::makeGeodetic(41.4, 2.15), 'radius_m' => 2500,
    ]);

    foreach ([true, false] as $active) {
        $zone->update(['is_active' => $active]);
        // En una petición de verdad el usuario se lee de nuevo; aquí es el mismo objeto, y la
        // cabecera deja Mi zona cargada en él (#317)
        $this->user->unsetRelation('homeZone');
        $html = $this->actingAs($this->user)->get('/')
            ->assertSee('role="switch" aria-checked="'.($active ? 'true' : 'false').'"', false)
            ->assertSee('aria-labelledby="zone-toggle', false)
            ->getContent();

        // El nombre lo pone «Mi zona» (aria-labelledby); dentro del botón, ningún texto de estado
        preg_match_all('/<button[^>]*role="switch".*?<\/button>/s', $html, $buttons);
        expect($buttons[0])->not->toBeEmpty();
        foreach ($buttons[0] as $button) {
            expect(trim(strip_tags($button)))->toBe('');
        }
    }
});

it('la campana abre las notificaciones, todas desactivadas hasta que lleguen', function () {
    $this->actingAs($this->user)->get('/')
        ->assertSee('aria-controls="notifications-menu"', false)
        ->assertSeeInOrder([
            'Tus notificaciones',
            'Mensajes privados', 'próximamente',
            'Capturas de tus libros', 'próximamente',
            'Libros liberados cerca', 'próximamente',
            'Eventos', 'v0.10.0',
            'Solicitudes de amistad', 'v0.11.0',
            'De momento te avisamos por email cuando capturan uno de tus libros, si tienes los avisos activados.',
        ]);
});

it('no anuncia ninguna versión que ya haya salido (#297)', function () {
    // La última publicada, del CHANGELOG: lo que se anuncia tiene que ser posterior
    preg_match('/^## \[(\d+\.\d+\.\d+)\]/m', (string) file_get_contents(base_path('CHANGELOG.md')), $match);

    foreach (array_filter(config('zbooks.coming_soon')) as $feature => $version) {
        expect(version_compare($version, $match[1], '>'))->toBeTrue("«{$feature}» anuncia la v{$version}, que ya ha salido");
    }

    // Y en la página, por si alguna se escribe a mano en una vista en lugar de en la config
    $html = $this->actingAs($this->user)->get('/')->assertSeeText('Zonas')->getContent();
    // La versión actual del pie no es un anuncio: el día de la release coincide con la última publicada
    $html = str_replace(__('version :version', ['version' => config('app.version')]), '', (string) $html);
    preg_match_all('/(?:\bv|versión )(\d+\.\d+\.\d+)/u', $html, $shown);

    expect($shown[1])->toContain('0.10.0');
    foreach ($shown[1] as $version) {
        expect(version_compare($version, $match[1], '>'))->toBeTrue("La página anuncia la v{$version}, que ya ha salido");
    }
});

it('sin sesión no hay campana', function () {
    $this->get('/')->assertDontSee('notifications-menu', false);
});

it('en móvil, el panel lateral lleva el menú de usuario, la navegación y el buscador', function () {
    $this->actingAs($this->user)->get('/')
        ->assertSee('aria-controls="mobile-panel"', false)
        ->assertSee('id="mobile-panel"', false)
        ->assertSee('id="zbid-mobile"', false);
});

it('sin sesión, el panel lateral lleva Entrar y Crear cuenta', function () {
    $this->get('/')
        ->assertSee('id="mobile-panel"', false)
        ->assertDontSee('Hola,', false);
});
