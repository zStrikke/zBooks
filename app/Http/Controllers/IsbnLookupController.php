<?php

namespace App\Http\Controllers;

use App\Books\Isbn;
use App\Books\OpenLibrary;
use App\Models\Work;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * «Buscar datos» al registrar un libro (#111). Si la obra ya está en zBooks, manda
 * ella (ADR-0017); si no, se busca en Open Library. Responde con un estado:
 * zbooks, found, not_found, unavailable o invalid.
 */
class IsbnLookupController extends Controller
{
    public function __invoke(Request $request, OpenLibrary $openLibrary): JsonResponse
    {
        $isbn = Isbn::normalize((string) $request->query('isbn', ''));

        if ($isbn === null) {
            return response()->json(['status' => 'invalid', 'message' => __('validation.isbn', ['attribute' => 'ISBN'])], 422);
        }

        $work = Work::firstWhere('isbn', $isbn);
        if ($work !== null) {
            return response()->json(['status' => 'zbooks', 'work' => $work->only(['title', 'author', 'language', 'cover_url'])]);
        }

        $datos = $openLibrary->lookup($isbn);

        return match ($datos) {
            null => response()->json(['status' => 'unavailable']),
            false => response()->json(['status' => 'not_found']),
            default => response()->json(['status' => 'found', 'work' => $datos]),
        };
    }
}
