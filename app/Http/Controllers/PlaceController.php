<?php

namespace App\Http\Controllers;

use App\Geo\Nominatim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Autocompletado de ciudades y pueblos al capturar (#130): para que la misma
 * ciudad se escriba siempre igual. Público, porque también capturan los
 * invitados (#131); Nominatim limita a una petición por segundo entre todos.
 */
class PlaceController extends Controller
{
    public function cities(Request $request, Nominatim $nominatim): JsonResponse
    {
        $consulta = trim((string) $request->query('q', ''));

        if (mb_strlen($consulta) < 3) {
            return response()->json(['results' => []]);
        }

        $resultados = $nominatim->search($consulta, app()->getLocale(), settlements: true);

        return $resultados === null
            ? response()->json(['message' => __('Too many searches. Try again in a moment.')], 429)
            : response()->json(['results' => $resultados]);
    }
}
