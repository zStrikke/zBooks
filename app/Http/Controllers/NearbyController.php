<?php

namespace App\Http\Controllers;

use App\Actions\Books\FindNearbyBooks;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Libros cerca (#172): solo con Mi zona encendida. La zona solo la ve su dueño.
 */
class NearbyController extends Controller
{
    public function __invoke(Request $request, FindNearbyBooks $finder): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        // La propiedad: la cabecera la reutiliza sin otra consulta (#317)
        $zone = $user->homeZone;

        return view('books.nearby', [
            'zone' => $zone,
            'books' => $zone?->is_active ? $finder->near($zone) : [],
        ]);
    }
}
