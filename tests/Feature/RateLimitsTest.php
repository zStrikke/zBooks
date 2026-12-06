<?php

use App\Http\RateLimits;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/*
| Límites con nombre de la web (#311): cada grupo con su contador. Antes, todos los
| `throttle:N,1` sin nombre compartían el mismo contador por persona.
*/

it('cada grupo tiene su límite por minuto', function (string $name, int $perMinute) {
    $limit = RateLimiter::limiter($name)(Request::create('/'));

    expect($limit->maxAttempts)->toBe($perMinute)->and($limit->decaySeconds)->toBe(60);
})->with([
    'páginas del ZBID' => [RateLimits::ZBID_PAGES, 30],
    'fotos' => [RateLimits::PHOTOS, 120],
    'sitios' => [RateLimits::PLACES, 30],
    'libros' => [RateLimits::BOOKS, 30],
    'reseñas' => [RateLimits::REVIEWS, 10],
    'capturas' => [RateLimits::CAPTURES, 10],
    'avisos' => [RateLimits::NOTICES, 10],
]);

it('ver las fotos de una ficha no gasta los intentos de las fichas', function () {
    foreach (range(1, 40) as $_) {
        $this->get('/reviews/999999/photo');
    }

    $this->get(route('zbid.search'))->assertOk();
});

it('gastar los intentos de un grupo no gasta los de otro', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    foreach (range(1, 30) as $_) {
        $this->getJson('/books/isbn?isbn=123')->assertUnprocessable();
    }
    $this->getJson('/books/isbn?isbn=123')->assertTooManyRequests();

    // Otro grupo, otro contador: buscar un sitio sigue funcionando
    $this->getJson('/places/search?q=ab')->assertOk();
});
