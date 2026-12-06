<?php

namespace App\Http\Controllers;

use App\Actions\Users\UpdateProfile;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

/**
 * Mi cuenta (#17): perfil (avatar y bio). La contraseña la cambia Fortify
 * (PUT /user/password, App\Actions\Fortify\UpdateUserPassword).
 */
class AccountController extends Controller
{
    /**
     * Good for learning: #[CurrentUser] es inyección contextual del contenedor (#311): pide
     * el usuario de la sesión por el parámetro, en vez de sacarlo de la petición y
     * comprobarlo a mano en cada controlador. La ruta ya exige sesión (middleware auth).
     */
    public function show(#[CurrentUser] User $user): View
    {
        // Mi zona, cargada en el usuario: la cabecera la reutiliza sin otra consulta (#317)
        return view('account.show', ['user' => $user, 'zone' => $user->homeZone]);
    }

    /**
     * La ficha de socio para imprimir (#293): las dos caras en una A4 apaisada. El PDF lo
     * hace el navegador, como la etiqueta del libro (ADR-0016)
     */
    public function card(Request $request, #[CurrentUser] User $user): View
    {
        return view('account.card-print', [
            'user' => $user,
            'badges' => $user->badges()->orderBy('earned_at')->orderBy('id')->get(),
            'own' => true,
            // Se abre desde el perfil o desde Mi cuenta: «Volver» lleva a la que toque
            'fromAccount' => $request->query('desde') === 'cuenta',
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request, #[CurrentUser] User $user, UpdateProfile $updater): RedirectResponse
    {
        /** @var array{bio?: string|null, avatar?: UploadedFile|null} $data */
        $data = $request->validated();
        $updater->update($user, $data);

        return to_route('account')->with(Notice::at('profile', __('Profile saved')));
    }

    public function destroyAvatar(#[CurrentUser] User $user, UpdateProfile $updater): RedirectResponse
    {
        $updater->removeAvatar($user);

        return to_route('account')->with(Notice::at('profile', __('Photo removed')));
    }
}
