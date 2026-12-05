<?php

namespace App\Actions\Books;

use App\Books\Isbn;
use App\Books\OpenLibrary;
use App\Books\ZbidGenerator;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Events\BookRegistered;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registrar un libro (#108): crea (o reutiliza, si el ISBN ya existe) la obra,
 * el ejemplar con su ZBID en la estantería de quien lo registra y la primera
 * entrada de su diario. La usará también la API (v0.11.0).
 *
 * Como mucho `zbooks.books.daily_limit` al día por persona (#265), contando los
 * que ha registrado desde la medianoche en hora de Madrid; para todo el mundo.
 */
class RegisterBook
{
    public function __construct(private ZbidGenerator $zbids, private OpenLibrary $openLibrary) {}

    /**
     * @param  array{isbn?: string|null, title: string, author: string, language?: string|null, condition?: string|null, note?: string|null}  $data  validado (StoreBookRequest)
     */
    public function register(User $user, array $data): Book
    {
        return DB::transaction(function () use ($user, $data): Book {
            $this->ensureBelowDailyLimit($user);
            $book = $this->createBook($user, $data);

            $book->journalEntries()->create([
                'user_id' => $user->id,
                'type' => JournalEntryType::Registered,
            ]);
            BookRegistered::dispatch($book);

            return $book;
        });
    }

    /**
     * El ejemplar, en la estantería de quien lo registra
     *
     * @param  array{isbn?: string|null, title: string, author: string, language?: string|null, condition?: string|null, note?: string|null}  $data
     */
    private function createBook(User $user, array $data): Book
    {
        return Book::create([
            'zbid' => $this->zbids->generate(Book::zbidTaken(...))->value,
            'work_id' => $this->work($data)->id,
            'registered_by' => $user->id,
            'current_holder_id' => $user->id,
            'status' => BookStatus::OnShelf,
            'condition' => $data['condition'] ?? null,
            // En la web, TrimStrings y ConvertEmptyStringsToNull ya dejan una nota en blanco en null
            'note' => $data['note'] ?? null,
            'note_author_id' => isset($data['note']) ? $user->id : null,
        ]);
    }

    /** Los que ha registrado hoy, también los borrados: borrar uno no devuelve su hueco */
    public function registeredToday(User $user): int
    {
        return Book::withTrashed()
            ->where('registered_by', $user->id)
            ->where('created_at', '>=', now(config('app.display_timezone'))->startOfDay()->utc())
            ->count();
    }

    /** Cuántos libros puede registrar todavía hoy */
    public function remainingToday(User $user): int
    {
        return max(0, self::dailyLimit() - $this->registeredToday($user));
    }

    public static function dailyLimit(): int
    {
        return (int) config('zbooks.books.daily_limit');
    }

    private function ensureBelowDailyLimit(User $user): void
    {
        // Bloquea al miembro: dos envíos a la vez no se cuelan los dos con el último hueco.
        // Why this way: se bloquea la fila del usuario, no los libros. El hueco que se
        // disputan es un libro que aún no existe (no hay fila que bloquear), y una restricción
        // de la base de datos no sabe contar «hoy, desde la medianoche en Madrid».
        User::query()->lockForUpdate()->findOrFail($user->id);

        if ($this->remainingToday($user) === 0) {
            throw ValidationException::withMessages([
                'daily_limit' => trans_choice('You can register up to :count book a day.|You can register up to :count books a day.', self::dailyLimit()),
            ]);
        }
    }

    /**
     * El ISBN manda (ADR-0017): con ISBN, la obra se reutiliza si ya existe; si es
     * nueva y Open Library la tiene, sus datos y su portada mandan sobre lo escrito
     * (#111). Sin ISBN, o si Open Library no la tiene, valen los datos escritos.
     *
     * @param  array{isbn?: string|null, title: string, author: string, language?: string|null}  $data
     */
    private function work(array $data): Work
    {
        $attributes = [
            'title' => trim($data['title']),
            'author' => trim($data['author']),
            'language' => $data['language'] ?? null,
        ];
        $isbn = Isbn::normalize((string) ($data['isbn'] ?? ''));

        if ($isbn === null) {
            return Work::create($attributes);
        }

        $existing = Work::firstWhere('isbn', $isbn);
        if ($existing !== null) {
            return $existing;
        }

        $openLibrary = $this->openLibrary->lookup($isbn);

        return Work::create([...$attributes, ...array_filter(is_array($openLibrary) ? $openLibrary : []), 'isbn' => $isbn]);
    }
}
