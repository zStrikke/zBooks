<?php

namespace App\Http\Controllers;

use App\Actions\Books\CaptureBook;
use App\Actions\Books\RegisterBook;
use App\Actions\Books\ReleaseBook;
use App\Actions\Books\UpdateBook;
use App\Books\ClaimLinks;
use App\Books\GuestCaptureGuard;
use App\Books\Zbid;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Libros: registrar uno (#108), Mis libros y la ficha del ejemplar (#109),
 * liberarlo (#129) y capturarlo, con o sin cuenta (#130, #131).
 * La ficha es pública, pero nunca dice quién lo registró ni quién lo tiene
 * (ADR-0010); su poseedor ve además la etiqueta y lo que puede hacer con él.
 */
class BookController extends Controller
{
    public const REGISTERED = 'book-registered';

    public const UPDATED = 'book-updated';

    public const RELEASED = 'book-released';

    public function index(Request $request): View
    {
        $user = $this->user($request);

        return view('books.index', [
            'books' => $user->heldBooks()->with('work')->latest('id')->get(),
            'travelling' => $user->travellingBooks()->with(['work', 'latestEntry'])->latest('updated_at')->get(),
        ]);
    }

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
        $book = $this->find($zbid);

        if ($zbid !== $book->code()->formatted()) {
            return redirect()->route('books.show', $book->code()->formatted(), 301);
        }

        return view('books.show', [
            'book' => $book,
            'entries' => $book->journalEntries()->oldest('id')->get(),
            'whereabouts' => $book->whereabouts(),
            'isHolder' => $request->user()?->can('manage', $book) ?? false,
        ]);
    }

    /**
     * URL corta del QR (#32): /c/{ZBID} lleva a la ficha. Es la que va impresa en la
     * etiqueta, así que no cambia aunque cambie la ficha.
     */
    public function short(string $zbid): RedirectResponse
    {
        $codigo = Zbid::fromInput($zbid);
        abort_unless($codigo !== null && Book::zbidTaken($codigo->value), 404);

        return to_route('books.show', $codigo->formatted());
    }

    /** Corregir los datos (#110): solo su poseedor */
    public function edit(Request $request, string $zbid): View
    {
        $book = $this->find($zbid);
        abort_unless($this->user($request)->can('manage', $book), 404);

        return view('books.edit', ['book' => $book, 'languages' => Work::languageNames()]);
    }

    public function update(Request $request, string $zbid, UpdateBook $updater): RedirectResponse
    {
        $book = $this->find($zbid);
        abort_unless($this->user($request)->can('manage', $book), 404);

        $updater->update($book, $request->only(['title', 'author', 'language', 'condition', 'note']));

        return to_route('books.show', $book->code()->formatted())->with('status', self::UPDATED);
    }

    /** Liberar (#129): solo su poseedor */
    public function releaseForm(Request $request, string $zbid): View
    {
        $book = $this->find($zbid);
        abort_unless($this->user($request)->can('manage', $book), 404);

        return view('books.release', ['book' => $book]);
    }

    public function release(Request $request, string $zbid, ReleaseBook $releaser): RedirectResponse
    {
        $book = $this->find($zbid);
        $user = $this->user($request);
        abort_unless($user->can('manage', $book), 404);

        $releaser->release($user, $book, $request->only(['latitude', 'longitude', 'place_name', 'hint']));

        return to_route('books.show', $book->code()->formatted())->with('status', self::RELEASED);
    }

    /** Capturar (#130, #131): cualquiera, con o sin cuenta, menos quien ya lo tiene */
    public function catchForm(Request $request, string $zbid): View|RedirectResponse
    {
        $book = $this->find($zbid);

        if ($request->user()?->can('manage', $book)) {
            return to_route('books.show', $book->code()->formatted());
        }

        return view('books.catch', [
            'book' => $book,
            'entries' => $book->journalEntries()->oldest('id')->get(),
        ]);
    }

    public function capture(
        Request $request,
        string $zbid,
        CaptureBook $capturer,
        GuestCaptureGuard $guard,
    ): RedirectResponse {
        $book = $this->find($zbid);
        $user = $request->user();

        if (! $user instanceof User) {
            $guard->check($request, $book);
            // El email para reclamarla (#132): se valida, se usa para enviar el enlace y no se guarda.
            // Solo si se lo queda: si ya lo ha dejado, no hay nada que reclamar.
            $email = $request->input('outcome') === 'keep'
                ? $request->validate(['email' => ['nullable', 'string', 'email', 'max:254']])['email'] ?? null
                : null;
        }

        $entry = $capturer->capture($user instanceof User ? $user : null, $book, $request->only([
            'comment', 'found', 'found_latitude', 'found_longitude', 'found_place',
            'outcome', 'left_latitude', 'left_longitude', 'left_place',
        ]));

        $email = (string) ($email ?? '');
        if ($email !== '') {
            ClaimLinks::send($entry, $email);
        }

        return to_route('books.caught', $book->code()->formatted())
            ->with('captured', $entry->id)
            ->with('claim_sent', $email !== '');
    }

    /** Libro capturado (#130, #131): la confirmación, justo después de capturarlo */
    public function caught(Request $request, string $zbid): View|RedirectResponse
    {
        $book = $this->find($zbid);
        $user = $request->user();
        $entry = $book->journalEntries()
            ->where('id', session('captured'))
            ->where('type', JournalEntryType::Caught)
            ->when($user, fn ($q) => $q->where('user_id', $user?->id), fn ($q) => $q->where('by_guest', true))
            ->first();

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
    public function label(Request $request, string $zbid): View
    {
        $book = $this->find($zbid);
        abort_unless($this->user($request)->can('manage', $book), 404);

        return view('books.label', ['book' => $book]);
    }

    /** El ejemplar de un ZBID escrito como sea, o 404 */
    private function find(string $zbid): Book
    {
        $codigo = Zbid::fromInput($zbid);

        return Book::with('work')->where('zbid', $codigo?->value)->firstOrFail();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
