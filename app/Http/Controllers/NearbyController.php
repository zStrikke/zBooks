<?php

namespace App\Http\Controllers;

use App\Actions\Books\FindNearbyBooks;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\View\View;

/**
 * Libros cerca (#172): solo con Mi zona encendida. La zona solo la ve su dueño.
 */
class NearbyController extends Controller
{
    public function __invoke(#[CurrentUser] User $user, FindNearbyBooks $finder): View
    {
        // La propiedad: la cabecera la reutiliza sin otra consulta (#317)
        $zone = $user->homeZone;

        return view('books.nearby', [
            'zone' => $zone,
            'books' => $zone?->is_active ? $finder->near($zone) : [],
        ]);
    }
}
