<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Avisos por email cuando capturan tu libro (#133). Se apagan desde el enlace
 * firmado del propio email, sin iniciar sesión (con un botón, para que un
 * programa que abra el enlace no los apague solo), y se encienden en Mi cuenta.
 */
class CatchNoticeController extends Controller
{
    public function confirmOff(User $user): View
    {
        return view('notices.off', ['user' => $user, 'done' => false]);
    }

    public function off(User $user): View
    {
        $user->forceFill(['notify_catches' => false])->save();

        return view('notices.off', ['user' => $user, 'done' => true]);
    }

    /** Mi cuenta: encender o apagar */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $user->forceFill(['notify_catches' => $request->boolean('notify_catches')])->save();

        return to_route('account')->withFragment('notices')->with(Notice::at('notices', __('Notices saved')));
    }
}
