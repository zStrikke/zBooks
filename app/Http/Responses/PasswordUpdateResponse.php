<?php

namespace App\Http\Responses;

use App\View\Components\Notice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\PasswordUpdateResponse as PasswordUpdateResponseContract;

/**
 * Tras cambiar la contraseña en Mi cuenta (#17): el aviso junto al formulario (#276),
 * como el resto de avisos, en lugar del código de estado de Fortify.
 */
class PasswordUpdateResponse implements PasswordUpdateResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        return $request->wantsJson()
            ? new JsonResponse('', 200)
            : back()->with(Notice::at('password', __('Password changed')));
    }
}
