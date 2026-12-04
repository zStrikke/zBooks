<?php

use App\Enums\Badge;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Support\Facades\Vite;

/*
| La ficha de socio apaisada gira con el botón (#82): Alpine y CSS 3D, así que se
| comprueba en Chromium qué cara queda fuera del lector de pantalla.
*/

pest()->group('navegador');

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
});

it('da la vuelta a la ficha y vuelve al anverso', function () {
    $user = User::factory()->create(['username' => 'zstrikke']);
    UserBadge::create(['user_id' => $user->id, 'badge' => Badge::FirstFlight, 'earned_at' => now()]);
    $this->actingAs($user);

    $page = visit('/u/zstrikke')
        ->assertAttribute('[aria-label="Ficha de socio, anverso"]', 'aria-hidden', 'false')
        ->assertAttribute('[aria-label="Ficha de socio, reverso: registro de insignias"]', 'aria-hidden', 'true')
        ->click('button[aria-pressed]');

    $page->assertAttribute('[aria-label="Ficha de socio, anverso"]', 'aria-hidden', 'true')
        ->assertAttribute('[aria-label="Ficha de socio, reverso: registro de insignias"]', 'aria-hidden', 'false')
        ->assertSee('Ver el anverso')
        ->click('button[aria-pressed]')
        ->assertAttribute('[aria-label="Ficha de socio, anverso"]', 'aria-hidden', 'false');
});
