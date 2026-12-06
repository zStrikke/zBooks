<?php

namespace App\Http\Controllers;

use App\Geo\Geocoder;
use App\Http\Controllers\Concerns\AnswersPlaceSearches;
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
    use AnswersPlaceSearches;

    public function search(Request $request, Geocoder $geocoder): JsonResponse
    {
        return $this->answerPlaceSearch($request, $geocoder);
    }

    public function cities(Request $request, Geocoder $geocoder): JsonResponse
    {
        return $this->answerPlaceSearch($request, $geocoder, settlements: true);
    }
}
