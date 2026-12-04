<?php

namespace App\Http\Controllers;

use App\Actions\Books\ShowBook;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ficha pública del ejemplar (#230, ADR-0022): por su identificador público, la que se
 * enlaza desde «Libros cerca». Solo lectura: sin el ZBID y sin acciones, ni para quien
 * lo tiene, porque el ZBID es la prueba de tener el libro en la mano (ADR-0015).
 */
class PublicBookController extends Controller
{
    public function show(Request $request, Book $book, ShowBook $page): View
    {
        return $this->page($request, $book, 'details', $page);
    }

    public function journey(Request $request, Book $book, ShowBook $page): View
    {
        return $this->page($request, $book, 'journey', $page);
    }

    private function page(Request $request, Book $book, string $tab, ShowBook $page): View
    {
        return view('books.show', [
            'book' => $book,
            'tab' => $tab,
            ...$page->show($book, withReviews: $tab === 'details', viewer: $request->user()),
            'isHolder' => false,
            'actionable' => false,
        ]);
    }
}
