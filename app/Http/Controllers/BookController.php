<?php

namespace App\Http\Controllers;

use App\Actions\Books\CaptureBook;
use App\Actions\Books\RegisterBook;
use App\Actions\Books\ReleaseBook;
use App\Actions\Books\TraceJourney;
use App\Actions\Books\UpdateBook;
use App\Books\ClaimLinks;
use App\Books\GuestCaptureGuard;
use App\Books\Zbid;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Http\Requests\Books\CaptureBookRequest;
use App\Http\Requests\Books\ReleaseBookRequest;
use App\Http\Requests\Books\StoreBookRequest;
use App\Http\Requests\Books\UpdateBookRequest;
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

    public function store(StoreBookRequest $request, RegisterBook $registerBook): RedirectResponse
    {
        /** @var array{isbn?: string|null, title: string, author: string, language?: string|null, condition?: string|null, note?: string|null} $data */
        $data = $request->validated();
        $book = $registerBook->register($this->user($request), $data);

        return to_route('books.show', $book->code()->formatted())->with('status', self::REGISTERED);
    }

    /**
     * /b/{zbid} acepta el código como lo escriba una persona y redirige a su forma
     * con guion (ADR-0015).
     */
    public function show(Request $request, string $zbid, TraceJourney $tracer): View|RedirectResponse
    {
        return $this->page($request, $zbid, 'books.show', $tracer);
    }

    /** Pestaña «Viaje» de la ficha (#171): pública, como el diario (CU-04) */
    public function journey(Request $request, string $zbid, TraceJourney $tracer): View|RedirectResponse
    {
        return $this->page($request, $zbid, 'books.journey', $tracer);
    }

    /**
     * URL corta del QR (#32): /c/{ZBID} lleva a la ficha. Es la que va impresa en la
     * etiqueta, así que no cambia aunque cambie la ficha.
     */
    public function short(string $zbid): RedirectResponse
    {
        $code = Zbid::fromInput($zbid);
        abort_unless($code !== null && Book::zbidTaken($code->value), 404);

        return to_route('books.show', $code->formatted());
    }

    /** Corregir los datos (#110): solo su poseedor */
    public function edit(Request $request, string $zbid): View
    {
        $book = $this->find($zbid);
        abort_unless($this->user($request)->can('manage', $book), 404);

        return view('books.edit', ['book' => $book, 'languages' => Work::languageNames()]);
    }

    public function update(UpdateBookRequest $request, UpdateBook $updater): RedirectResponse
    {
        $book = $request->book();
        /** @var array{title?: string, author?: string, language?: string|null, condition?: string|null, note?: string|null} $data */
        $data = $request->validated();
        $updater->update($book, $data);

        return to_route('books.show', $book->code()->formatted())->with('status', self::UPDATED);
    }

    /** Liberar (#129): solo su poseedor */
    public function releaseForm(Request $request, string $zbid): View
    {
        $book = $this->find($zbid);
        abort_unless($this->user($request)->can('manage', $book), 404);

        return view('books.release', ['book' => $book]);
    }

    public function release(ReleaseBookRequest $request, ReleaseBook $releaser): RedirectResponse
    {
        $book = $request->book();
        /** @var array{latitude: numeric, longitude: numeric, place_name: string, hint?: string|null} $data */
        $data = $request->validated();
        $releaser->release($this->user($request), $book, $data);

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

    public function capture(CaptureBookRequest $request, CaptureBook $capturer, GuestCaptureGuard $guard): RedirectResponse
    {
        $book = $request->book();
        $user = $request->user();

        if (! $user instanceof User) {
            $guard->check($request, $book);
        }

        /** @var array{comment?: string|null, found: string, found_latitude?: numeric, found_longitude?: numeric, found_place?: string, outcome: string, left_latitude?: numeric, left_longitude?: numeric, left_place?: string, email?: string|null} $data */
        $data = $request->validated();
        $entry = $capturer->capture($user instanceof User ? $user : null, $book, $data);

        // El email para reclamarla (#132): solo de un invitado que se lo queda; se usa y no se guarda
        $email = (string) ($data['email'] ?? '');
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

    /** La ficha y su pestaña «Viaje» comparten página; $route dice cuál se enseña */
    private function page(Request $request, string $zbid, string $route, TraceJourney $tracer): View|RedirectResponse
    {
        $book = $this->find($zbid);

        if ($zbid !== $book->code()->formatted()) {
            return redirect()->route($route, $book->code()->formatted(), 301);
        }

        return view('books.show', [
            'book' => $book,
            'tab' => $route === 'books.journey' ? 'journey' : 'details',
            'entries' => $book->journalEntries()->oldest('id')->get(),
            'whereabouts' => $book->whereabouts(),
            'journey' => $tracer->trace($book),
            'isHolder' => $request->user()?->can('manage', $book) ?? false,
        ]);
    }

    /** El ejemplar de un ZBID escrito como sea, o 404 */
    private function find(string $zbid): Book
    {
        $code = Zbid::fromInput($zbid);

        return Book::with('work')->where('zbid', $code?->value)->firstOrFail();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
