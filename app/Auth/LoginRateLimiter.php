<?php

namespace App\Auth;

use App\Actions\Fortify\AuthenticateUser;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * Los 5 intentos de login por minuto cuentan por persona, no por lo que se escribe
 * (#360): «zStrikke», «ZSTRIKKE» y su email comparten el límite.
 *
 * Why this way: desde Fortify 1.45 el limitador busca a la persona con
 * retrieveByCredentials(['login' => …]), pero «login» no es una columna (es email o
 * username). En PostgreSQL esa consulta falla y aborta la transacción en la que esté;
 * aquí se busca como en el propio login (AuthenticateUser).
 */
class LoginRateLimiter extends FortifyLoginRateLimiter
{
    /**
     * @param  Request  $request
     */
    protected function resolveUser($request): ?User
    {
        $login = $request->input(Fortify::username());

        return is_string($login) ? AuthenticateUser::find($login) : null;
    }
}
