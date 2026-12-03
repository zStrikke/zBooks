<?php

namespace App\Http\Controllers;

use App\Actions\Books\CorrectReview;
use App\Actions\Books\DeleteReview;
use App\Actions\Books\ReviewBook;
use App\Http\Requests\Books\StoreReviewRequest;
use App\Http\Requests\Books\UpdateReviewRequest;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Reseñas de un ejemplar (#221). Cada persona tiene como mucho una por ejemplar,
 * así que las rutas no llevan su id: /b/{zbid}/review es la mía.
 */
class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, ReviewBook $reviewer): RedirectResponse
    {
        $book = $request->book();
        /** @var array{rating: int|string, body: string, photo?: UploadedFile|null} $data */
        $data = $request->validated();
        try {
            $reviewer->review($this->user($request), $book, $data);
        } catch (ValidationException $e) {
            // Ya la reseñó (p. ej., desde otra pestaña): el aviso sale en la sección de reseñas
            throw $e->redirectTo($this->bookUrl($book));
        }

        return $this->toBook($book, __('Review published.'));
    }

    public function edit(Request $request, Book $book): View
    {
        $review = $this->ownReview($request, $book);
        Gate::authorize('update', $review);

        return view('books.review-edit', ['book' => $book, 'review' => $review]);
    }

    public function update(UpdateReviewRequest $request, CorrectReview $corrector): RedirectResponse
    {
        /** @var array{rating: int|string, body: string, photo?: UploadedFile|null, remove_photo?: bool|string|null} $data */
        $data = $request->validated();
        $corrector->correct($request->review(), $data);

        return $this->toBook($request->book(), __('Review corrected.'));
    }

    /** Borrarla cuando quiera: queda «Reseña borrada por el usuario» y se conserva para moderar */
    public function destroy(Request $request, Book $book, DeleteReview $deleter): RedirectResponse
    {
        $review = $this->ownReview($request, $book);
        Gate::authorize('delete', $review);
        $deleter->delete($review);

        return $this->toBook($book, __('Review deleted.'));
    }

    private function ownReview(Request $request, Book $book): Review
    {
        $review = Review::ownOf($this->user($request), $book);
        abort_if($review === null, 404);

        return $review;
    }

    private function toBook(Book $book, string $notice): RedirectResponse
    {
        return redirect($this->bookUrl($book))->with(Notice::at('reviews', $notice));
    }

    private function bookUrl(Book $book): string
    {
        return route('books.show', $book->code()->formatted()).'#reviews';
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
