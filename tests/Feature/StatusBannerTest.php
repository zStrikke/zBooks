<?php

use App\Http\Controllers\BookController;
use Laravel\Fortify\Fortify;

/*
| La banda de avisos del layout (#259): pinta las frases ya traducidas y nunca
| un código de estado, aunque nadie lo haya apuntado en ninguna lista
*/

it('pinta en la banda un aviso que ya llega traducido', function () {
    $this->withSession(['status' => 'Tu email está verificado. ¡Bienvenido a zBooks!'])
        ->get(route('home'))
        ->assertSeeText('Tu email está verificado');
});

it('no pinta en crudo un código de estado que no conoce', function (string $code) {
    $this->withSession(['status' => $code])
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee($code, false);
})->with([
    'uno inventado' => 'something-new-happened',
    'de una sola palabra' => 'archived',
    'de Fortify' => Fortify::PASSWORD_UPDATED,
    'una clave sin traducir' => 'passwords.missing',
    'con guion bajo' => 'thing_done',
    'de zBooks' => BookController::RETIRED,
]);
