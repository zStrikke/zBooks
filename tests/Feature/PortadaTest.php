<?php

use App\Models\User;

it('muestra la portada', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Deja un libro donde alguien lo encuentre.')
        ->assertSee('Cómo funciona');
});

it('muestra la versión de la aplicación en el pie', function () {
    $this->get('/')->assertSee(config('app.version'));
});

describe('buscador de ZBID (#107)', function () {
    it('lee el código como lo escriba la persona y lo muestra con su guion', function () {
        $this->get(route('zbid.buscar', ['codigo' => '  7k3m q9td ']))
            ->assertOk()
            ->assertSee('7K3M-Q9TD');
    });

    it('avisa si lo escrito no es un ZBID, sin repetirlo en la página', function () {
        $this->get(route('zbid.buscar', ['codigo' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertSee('Eso no parece un código de zBooks')
            ->assertDontSee('alert(1)', escape: false);
    })->group('critico');

    it('sin código, explica qué escribir', function () {
        $this->get(route('zbid.buscar'))
            ->assertOk()
            ->assertSee('Escribe el código de la etiqueta del libro');
    });
});

it('la cabecera ya no enlaza a «Cómo funciona»: está en la portada y en el pie', function () {
    $html = $this->get('/')->getContent();
    preg_match('~<header\b.*?</header>~s', $html, $cabecera);

    expect($cabecera[0] ?? '')->not->toContain('#como-funciona')
        ->and($html)->toContain('id="como-funciona"');
});

it('«Registrar mi primer libro» funciona: sin sesión lleva a crear la cuenta; con sesión, a registrar el libro', function () {
    $this->get('/')->assertSee('href="'.route('register').'"', false)->assertDontSee('Disponible en la versión 0.3.0');
    $this->actingAs(User::factory()->create())->get('/')->assertSee('href="'.route('books.create').'"', false);
});
