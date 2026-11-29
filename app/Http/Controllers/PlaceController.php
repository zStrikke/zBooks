<?php

namespace App\Http\Controllers;

use App\Geo\Nominatim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Buscadores de sitios del ciclo (#130, #131): ciudades y pueblos para «¿Dónde
 * lo encontraste?», y cualquier sitio para marcar un punto. Públicos, porque
 * también capturan los invitados; Nominatim limita a una petición por segundo
 * entre todos.
 */
class PlaceController extends Controller
{
    public function search(Request $request, Nominatim $nominatim): JsonResponse
    {
        return $this->answer($request, $nominatim, settlements: false);
    }

    public function cities(Request $request, Nominatim $nominatim): JsonResponse
    {
        return $this->answer($request, $nominatim, settlements: true);
    }

    private function answer(Request $request, Nominatim $nominatim, bool $settlements): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 3) {
            return response()->json(['results' => []]);
        }

        $results = $nominatim->search($query, app()->getLocale(), $settlements);

        return $results === null
            ? response()->json(['message' => __('Too many searches. Try again in a moment.')], 429)
            : response()->json(['results' => $results]);
    }
}
