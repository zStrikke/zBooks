<?php

namespace App\Http\Controllers;

use App\Actions\Books\RegisterBook;
use App\Books\Zbid;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Libros (#108): registrar uno y su ficha. De momento la ficha solo la ve su
 * poseedor; la vista pública y Mis libros llegan con la #109.
 */
class BookController extends Controller
{
    public const REGISTERED = 'book-registered';

    public function create(): View
    {
        return view('books.create', ['languages' => Work::languageNames()]);
    }

    public function store(Request $request, RegisterBook $registrar): RedirectResponse
    {
        $book = $registrar->register(
            $this->user($request),
            $request->only(['isbn', 'title', 'author', 'language', 'condition', 'note']),
        );

        return to_route('books.show', $book->code()->formatted())->with('status', self::REGISTERED);
    }

    /**
     * /b/{zbid} acepta el código como lo escriba una persona y redirige a su forma
     * con guion (ADR-0015).
     */
    public function show(Request $request, string $zbid): View|RedirectResponse
    {
        $codigo = Zbid::fromInput($zbid);
        $book = $codigo ? Book::with('work')->firstWhere('zbid', $codigo->value) : null;

        abort_unless($book !== null && $this->user($request)->can('manage', $book), 404);

        if ($zbid !== $book->code()->formatted()) {
            return redirect()->route('books.show', $book->code()->formatted(), 301);
        }

        return view('books.show', ['book' => $book]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
