<?php

use Illuminate\Container\Attributes\CurrentUser;

/*
| Las acciones que piden el usuario de la sesión con #[CurrentUser] (#311) tienen que ir
| tras el middleware auth: sin sesión, un User no nulo daría un TypeError (500) en vez de
| llevar a entrar.
*/

it('toda acción que pide #[CurrentUser] User (sin null) va tras el middleware auth (#311)', function () {
    // Sin sesión, un User no nulo daría un TypeError (500) en vez de llevar a entrar
    $withCurrentUser = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => is_string($route->getAction('uses')) && str_starts_with($route->getAction('uses'), 'App\\Http\\Controllers\\'))
        ->filter(function ($route) {
            [$class, $method] = array_pad(explode('@', $route->getAction('uses')), 2, '__invoke');
            $params = (new ReflectionMethod($class, $method))->getParameters();

            return collect($params)->contains(fn (ReflectionParameter $p) => $p->getAttributes(CurrentUser::class) !== []
                && ! $p->allowsNull());
        })
        ->values();
    $unprotected = $withCurrentUser
        ->reject(fn ($route) => collect($route->middleware())->contains(fn ($m) => is_string($m) && ($m === 'auth' || str_starts_with($m, 'auth:'))))
        ->map(fn ($route) => $route->uri())
        ->values()
        ->all();

    // Que el filtro encuentra algo: si no, el test pasaría sin mirar nada
    expect($withCurrentUser->count())->toBeGreaterThan(20)
        ->and($unprotected)->toBe([]);
});
