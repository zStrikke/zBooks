<?php

namespace App\Http\Controllers;

use App\Actions\Books\CaptureBook;
use App\Actions\Books\FindCaughtEntry;
use App\Actions\Books\RegisterBook;
use App\Actions\Books\ReleaseBook;
use App\Actions\Books\RetireBook;
use App\Actions\Books\ShowBook;
use App\Actions\Books\ShowShelf;
use App\Actions\Books\UpdateBook;
use App\Enums\BookStatus;
use App\Http\Antispam\GuestCaptureGuard;
use App\Http\Requests\Books\CaptureBookRequest;
use App\Http\Requests\Books\ReleaseBookRequest;
use App\Http\Requests\Books\RetireBookRequest;
use App\Http\Requests\Books\StoreBookRequest;
use App\Http\Requests\Books\UpdateBookRequest;
use App\Models\Book;
use App\Models\DetailsReport;
use App\Models\User;
use App\Models\Work;
use App\View\Components\Notice;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Libros: registrar uno (#108), Mis libros y la ficha del ejemplar (#109),
 * liberarlo (#129), capturarlo, con o sin cuenta (#130, #131), y retirarlo (#224).
 * La ficha es pública, pero nunca dice quién lo registró ni quién lo tiene
 * (ADR-0010); su poseedor ve además la etiqueta y lo que puede hacer con él.
 *
 * El ejemplar llega ya buscado por el route binding de {zbid} (AppServiceProvider):
 * escrito como sea, o 404. La ficha y su viaje los lleva a la forma con guion
 * el middleware CanonicalZbid (#195).
 */
class BookController extends Controller
{
    public function index(#[CurrentUser] User $user, ShowShelf $shelf): View
    {
        return view('books.index', $shelf->for($user));
    }

    public function create(#[CurrentUser] User $user, RegisterBook $registerBook): View
    {
        return view('books.create', [
            'languages' => Work::languageNames(),
            'registeredToday' => $registerBook->registeredToday($user),
            'dailyLimit' => RegisterBook::dailyLimit(),
        ]);
    }

    public function store(StoreBookRequest $request, #[CurrentUser] User $user, RegisterBook $registerBook): RedirectResponse
    {
        /** @var array{isbn?: string|null, title: string, author: string, language?: string|null, condition?: string|null, note?: string|null} $data */
        $data = $request->validated();
        $book = $registerBook->register($user, $data);

        return to_route('books.show', $book->code()->formatted())->with(Notice::at('book', __('Registered! This is its ZBID: write it down or keep its label.')));
    }

    public function show(Request $request, Book $book, ShowBook $page): View
    {
        return $this->page($request, $book, 'details', $page);
    }

    /** Pestaña «Viaje» de la ficha (#171): pública, como el diario (CU-04) */
    public function journey(Request $request, Book $book, ShowBook $page): View
    {
        return $this->page($request, $book, 'journey', $page);
    }

    /**
     * URL corta del QR (#32): /c/{ZBID} lleva a la ficha. Es la que va impresa en la
     * etiqueta, así que acepta el código como venga.
     */
    public function short(Book $book): RedirectResponse
    {
        return to_route('books.show', $book->code()->formatted());
    }

    /** «Corregir datos» o «Cambiar el estado» (#110, #291): según lo que pueda cambiar */
    public function edit(#[CurrentUser] User $user, Book $book): View
    {
        abort_unless($user->can('edit', $book), 404);

        $fields = UpdateBook::editableFields($user, $book);

        return view('books.edit', [
            'book' => $book,
            'fields' => $fields,
            'languages' => Work::languageNames(),
            // Si ya ha reportado sus datos, no se le invita a hacerlo otra vez (#291, #317). Solo
            // hace falta cuando los datos salen sin campos (con todos editables, no se enseña)
            'detailsReported' => ! in_array('title', $fields, true) && DetailsReport::pendingBy($user, $book),
        ]);
    }

    public function update(UpdateBookRequest $request, #[CurrentUser] User $user, UpdateBook $updater): RedirectResponse
    {
        $book = $request->book();
        /** @var array{title?: string, author?: string, language?: string|null, condition?: string|null, note?: string|null} $data */
        $data = $request->validated();
        $notice = $user->can('correct', $book) ? __('Details corrected.') : __('Condition saved.');
        $updater->update($user, $book, $data);

        return to_route('books.show', $book->code()->formatted())->with(Notice::at('book', $notice));
    }

    /** Liberar (#129): solo su poseedor */
    public function releaseForm(#[CurrentUser] User $user, Book $book): View
    {
        abort_unless($user->can('manage', $book), 404);

        return view('books.release', ['book' => $book]);
    }

    public function release(ReleaseBookRequest $request, #[CurrentUser] User $user, ReleaseBook $releaser): RedirectResponse
    {
        $book = $request->book();
        /** @var array{latitude: numeric, longitude: numeric, place_name: string, hint?: string|null} $data */
        $data = $request->validated();
        $releaser->release($user, $book, $data);

        return to_route('books.show', $book->code()->formatted())->with(Notice::at('book', __('Released! Its journey starts now: you will follow it in «Travelling», in My books.')));
    }

    /** Retirar (#224): la confirmación, solo para quien lo registró y lo tiene en su estantería */
    public function retireForm(#[CurrentUser] User $user, Book $book): View
    {
        abort_unless($user->can('retire', $book), 404);

        return view('books.retire', ['book' => $book]);
    }

    public function retire(RetireBookRequest $request, #[CurrentUser] User $user, RetireBook $retirer): RedirectResponse
    {
        $book = $request->book();
        $retirer->retire($user, $book);

        return to_route('books.show', $book->code()->formatted())->with(Notice::at('book', __('Retired. You will find it in «Retired», in My books.')));
    }

    /** Capturar (#130, #131): cualquiera, con o sin cuenta, menos quien ya lo tiene */
    public function catchForm(Request $request, Book $book): View|RedirectResponse
    {
        if ($request->user()?->can('manage', $book)) {
            return to_route('books.show', $book->code()->formatted());
        }

        return view('books.catch', [
            'book' => $book,
            'entries' => $book->journalEntries()->oldest('id')->get(),
        ]);
    }

    public function capture(CaptureBookRequest $request, CaptureBook $capturer, GuestCaptureGuard $guard): RedirectResponse
    {
        $book = $request->book();
        $user = $request->user();
        /** @var array{comment?: string|null, found: string, found_latitude?: numeric, found_longitude?: numeric, found_place?: string, outcome: string, left_latitude?: numeric, left_longitude?: numeric, left_place?: string, email?: string|null} $data */
        $data = $request->validated();
        try {
            $entry = $capturer->capture($user instanceof User ? $user : null, $book, $data);
        } catch (Throwable $e) {
            // El invitado reservó un intento del libro al pasar el antispam: si no se guarda, vuelve (#205)
            if (! $user instanceof User) {
                $guard->refund($book);
            }
            throw $e;
        }

        return to_route('books.caught', $book->code()->formatted())
            ->with('captured', $entry->id)
            ->with('claim_sent', $entry->claim_token_hash !== null);
    }

    /** Libro capturado (#130, #131): la confirmación, justo después de capturarlo */
    public function caught(Request $request, Book $book, FindCaughtEntry $finder): View|RedirectResponse
    {
        $user = $request->user();
        $entry = $finder->find($book, $user instanceof User ? $user : null, session('captured'));

        if ($entry === null) {
            return to_route('books.show', $book->code()->formatted());
        }

        return view('books.caught', [
            'book' => $book,
            'entry' => $entry,
            'entries' => $book->journalEntries()->oldest('id')->get(),
            'kept' => $book->status !== BookStatus::Released,
            'guest' => $entry->by_guest,
        ]);
    }

    /** Etiqueta para imprimir (#32, ADR-0016): solo para su poseedor */
    public function label(#[CurrentUser] User $user, Book $book): View
    {
        abort_unless($user->can('manage', $book), 404);

        return view('books.label', ['book' => $book]);
    }

    /** La ficha y su pestaña «Viaje» comparten página; $tab dice cuál se enseña */
    private function page(Request $request, Book $book, string $tab, ShowBook $page): View
    {
        return view('books.show', [
            'book' => $book,
            'tab' => $tab,
            ...$page->show($book, withReviews: $tab === 'details', viewer: $request->user()),
            'isHolder' => $request->user()?->can('manage', $book) ?? false,
            // Por ZBID: quien llega tiene el código, así que ve el ZBID y las acciones (#230)
            'actionable' => true,
        ]);
    }
}
