<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Fortify;

/**
 * Login con email o nombre de usuario (#11). Si lo escrito lleva @, se busca
 * por email; si no, por username sin distinguir mayúsculas (como su índice único).
 */
class AuthenticateUser
{
    public function __invoke(Request $request): ?User
    {
        $user = self::find((string) $request->input(Fortify::username()));
        $password = (string) $request->input('password');

        return $user !== null && Hash::check($password, $user->password) ? $user : null;
    }

    /** La persona a la que se refiere lo escrito; también la usa LoginRateLimiter */
    public static function find(string $login): ?User
    {
        $login = mb_strtolower(trim($login));
        if ($login === '') {
            return null;
        }

        return str_contains($login, '@')
            ? User::where('email', $login)->first()
            : User::whereRaw('lower(username) = ?', [$login])->first();
    }
}
