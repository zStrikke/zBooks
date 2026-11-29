<?php

namespace App\Actions\Books;

use App\Books\Isbn;
use App\Books\OpenLibrary;
use App\Books\ZbidGenerator;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;
use App\Rules\Isbn as IsbnRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Registrar un libro (#108): crea (o reutiliza, si el ISBN ya existe) la obra,
 * el ejemplar con su ZBID en la estantería de quien lo registra y la primera
 * entrada de su diario. La usará también la API (v0.11.0).
 */
class RegisterBook
{
    public function __construct(private ZbidGenerator $zbids, private OpenLibrary $openLibrary) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function register(User $user, array $input): Book
    {
        /** @var array{isbn?: string|null, title: string, author: string, language?: string|null, condition?: string|null, note?: string|null} $data */
        $data = Validator::make($input, self::rules())->validate();

        return DB::transaction(function () use ($user, $data): Book {
            $book = Book::create([
                'zbid' => $this->zbids->generate(Book::zbidTaken(...))->value,
                'work_id' => $this->work($data)->id,
                'registered_by' => $user->id,
                'current_holder_id' => $user->id,
                'status' => BookStatus::OnShelf,
                'condition' => $data['condition'] ?? null,
                // En la web, TrimStrings y ConvertEmptyStringsToNull ya dejan una nota en blanco en null
                'note' => $data['note'] ?? null,
            ]);

            $book->journalEntries()->create([
                'user_id' => $user->id,
                'type' => JournalEntryType::Registered,
            ]);

            return $book;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'isbn' => ['nullable', 'string', 'max:20', new IsbnRule],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'language' => ['nullable', Rule::in(Work::LANGUAGES)],
            'condition' => ['nullable', Rule::enum(BookCondition::class)],
            'note' => ['nullable', 'string', 'max:'.Book::NOTE_MAX],
        ];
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
