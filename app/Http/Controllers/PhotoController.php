<?php

namespace App\Http\Controllers;

use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Las fotos de las reseñas (#226) y del diario (#217), desde el disco privado: se
 * ven mientras su contenido se ve. Oculto, 404, salvo a quien modera, que la necesita
 * para revisarla. Borrado el contenido o el libro, 404 para todos (el binding ya deja
 * fuera lo borrado).
 */
class PhotoController extends Controller
{
    public function review(Request $request, Review $review): StreamedResponse
    {
        return $this->serve($request, $review);
    }

    public function entry(Request $request, JournalEntry $entry): StreamedResponse
    {
        return $this->serve($request, $entry);
    }

    private function serve(Request $request, Review|JournalEntry $content): StreamedResponse
    {
        $moderator = $request->user() instanceof User && $request->user()->canModerate();
        abort_unless($content->photo !== null && $content->book !== null, 404);
        abort_unless($content->showsPhoto() || $moderator, 404);

        // Caché privada y corta: al ocultarla, la foto deja de verse en unos minutos
        return Storage::disk($content::PHOTO_DISK)->response($content->photo, headers: [
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
