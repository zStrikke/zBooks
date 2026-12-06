<?php

namespace App\Http\Controllers;

use App\Books\Zbid;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Buscador de ZBID (#107, #109): lee el código como lo escriba la persona (ADR-0015)
 * y, si existe, lleva a su ficha; si no, dice por qué. Lo escrito no se repite en la
 * página, solo el código ya leído. Era una closure de routes/web.php (#195). No usa
 * el route binding de {zbid}: aquí el código llega en la query y, si no existe, la
 * página lo explica en lugar de dar 404.
 */
class ZbidSearchController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $typed = trim((string) $request->query('code', ''));
        $zbid = Zbid::fromInput($typed);

        // Why this way: zbidTaken() cuenta también los borrados (un código no se reutiliza nunca),
        // pero aquí uno borrado llevaría a una ficha que da 404: mejor explicar que no existe (#311)
        if ($zbid !== null && Book::query()->where('zbid', $zbid->value)->exists()) {
            return to_route('books.show', $zbid->formatted());
        }

        return view('zbid.search', ['typed' => $typed !== '', 'zbid' => $zbid]);
    }
}
