<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * La foto de una reseña (#226), desde el disco privado: se ve mientras la reseña
 * se ve. Oculta, 404, salvo a quien modera, que la necesita para revisarla. Borrada
 * la reseña o el libro, 404 para todos (el binding ya deja fuera las borradas).
 */
class ReviewPhotoController extends Controller
{
    public function __invoke(Request $request, Review $review): StreamedResponse
    {
        $moderator = $request->user() instanceof User && $request->user()->canModerate();
        abort_unless($review->photo !== null && $review->book !== null, 404);
        abort_unless($review->showsPhoto() || $moderator, 404);

        // Caché privada y corta: al ocultar la reseña, la foto deja de verse en unos minutos
        return Storage::disk(Review::PHOTO_DISK)->response($review->photo, headers: [
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
