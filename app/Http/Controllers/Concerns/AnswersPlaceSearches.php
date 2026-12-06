<?php

namespace App\Http\Controllers\Concerns;

use App\Geo\Geocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * La respuesta de los buscadores de sitios (#18, #130, #131, #311): Mi zona, liberar y
 * capturar preguntan lo mismo al Geocoder. Con menos de 3 letras no se pregunta; si el
 * Geocoder pide esperar, 429.
 */
trait AnswersPlaceSearches
{
    private function answerPlaceSearch(Request $request, Geocoder $geocoder, bool $settlements = false): JsonResponse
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
