<?php

namespace App\Http\Controllers;

use App\Actions\Users\UpdateProfile;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use App\View\Components\Notice;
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
    public function show(Request $request): View
    {
        $user = $this->user($request);

        // Mi zona, cargada en el usuario: la cabecera la reutiliza sin otra consulta (#317)
        return view('account.show', ['user' => $user, 'zone' => $user->homeZone]);
    }

    public function updateProfile(UpdateProfileRequest $request, UpdateProfile $updater): RedirectResponse
    {
        /** @var array{bio?: string|null, avatar?: UploadedFile|null} $data */
        $data = $request->validated();
        $updater->update($this->user($request), $data);

        return to_route('account')->with(Notice::at('profile', __('Profile saved')));
    }

    public function destroyAvatar(Request $request, UpdateProfile $updater): RedirectResponse
    {
        $updater->removeAvatar($this->user($request));

        return to_route('account')->with(Notice::at('profile', __('Photo removed')));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
