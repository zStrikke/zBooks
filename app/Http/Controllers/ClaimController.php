<?php

namespace App\Http\Controllers;

use App\Actions\Books\ClaimCapture;
use App\Books\ClaimLinks;
use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reclamar una captura hecha sin cuenta (#132): el enlace del email. Sin sesión,
 * pide entrar o crear una cuenta y vuelve aquí; con sesión, un botón la reclama.
 * Solo mientras el libro siga en manos del invitado.
 */
class ClaimController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $entry = ClaimLinks::find($token);
        abort_if($entry === null, 404);

        if ($request->user() === null) {
            // Después de entrar o registrarse (y verificar el email), de vuelta aquí
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return view('claims.show', [
            'entry' => $entry,
            'book' => $entry->book()->with('work')->firstOrFail(),
            'expired' => $entry->claim_expires_at?->isPast() ?? true,
            'moved' => ! ClaimCapture::stillHeld($entry),
        ]);
    }

    public function claim(Request $request, string $token, ClaimCapture $claimer): RedirectResponse
    {
        $entry = ClaimLinks::find($token);
        abort_if($entry === null || ($entry->claim_expires_at?->isPast() ?? true), 404);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $zbid = $entry->book()->firstOrFail()->code()->formatted();

        // Si el libro ya siguió su viaje, de vuelta a la página del enlace, que lo explica
        if (! $claimer->claim($user, $entry)) {
            return to_route('claims.show', $token);
        }

        return to_route('books.show', $zbid)->with(Notice::at('book', __('The catch is yours, and the book is on your shelf.')));
    }
}
