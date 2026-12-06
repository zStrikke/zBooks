<?php

namespace App\Http\Controllers;

use App\Geo\Geocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Buscadores de sitios del ciclo (#130, #131): ciudades y pueblos para «¿Dónde
 * lo encontraste?», y cualquier sitio para marcar un punto. Públicos, porque
 * también capturan los invitados. Responde el Geocoder de la configuración
 * (ADR-0025); el de Nominatim limita a una petición por segundo entre todos.
 */
class PlaceController extends Controller
{
    public function search(Request $request, Geocoder $geocoder): JsonResponse
    {
        return $this->answer($request, $geocoder, settlements: false);
    }

    public function cities(Request $request, Geocoder $geocoder): JsonResponse
    {
        return $this->answer($request, $geocoder, settlements: true);
    }

    private function answer(Request $request, Geocoder $geocoder, bool $settlements): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 3) {
            return response()->json(['results' => []]);
        }

        $results = $geocoder->search($query, app()->getLocale(), $settlements);

        return $results === null
            ? response()->json(['message' => __('Too many searches. Try again in a moment.')], 429)
            : response()->json(['results' => $results]);
    }
}
