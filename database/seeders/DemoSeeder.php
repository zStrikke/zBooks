<?php

namespace Database\Seeders;

use App\Books\ZbidGenerator;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Demo en Barcelona (#34): personas ficticias, libros reales (título y autor) y
 * viajes por la ciudad, con alguno que sale de ella. La usa `zbooks:demo`, nunca
 * `db:seed`. Lo de la demo se reconoce por el dominio del email y se rehace entero.
 */
class DemoSeeder extends Seeder
{
    /** Dominio reservado para pruebas (RFC 2606): ningún email llega a nadie */
    public const DOMAIN = 'demo.zbooks.test';

    public const PASSWORD = 'demo-zbooks';

    /** Sitios reales: [nombre, latitud, longitud] */
    private const PLACES = [
        'sol' => ['Plaça del Sol, Gràcia', 41.40196, 2.15675],
        'fuster' => ['Biblioteca Jaume Fuster, Barcelona', 41.40690, 2.15080],
        'jardinets' => ['Jardinets de Gràcia, Barcelona', 41.39730, 2.15940],
        'llibertat' => ['Mercat de la Llibertat, Barcelona', 41.39900, 2.15300],
        'guell' => ['Parc Güell, Baixada de la Glòria', 41.41000, 2.15550],
        'sagrada' => ['Biblioteca Sagrada Família, Barcelona', 41.40470, 2.17710],
        'ciutadella' => ['Parc de la Ciutadella, Barcelona', 41.38810, 2.18730],
        'sants' => ['Estació de Sants, Barcelona', 41.37920, 2.14000],
        'franca' => ['Estació de França, Barcelona', 41.38420, 2.18440],
        'girona' => ['Girona', 41.97940, 2.82140],
        'tarragona' => ['Tarragona', 41.11890, 1.24450],
        'barcelona' => ['Barcelona', 41.38740, 2.16860],
        'perpignan' => ['Gare de Perpignan, Perpinyà', 42.69650, 2.87960],
    ];

    /** @var array<string, User> */
    private array $users = [];

    public function __construct(private ZbidGenerator $zbids) {}

    public function run(): void
    {
        $this->clear();
        foreach (['ana', 'marcos', 'lucia', 'jordi'] as $name) {
            $this->users[$name] = $this->user($name);
        }
        $this->zone($this->users['ana'], 'sol');
        foreach (DemoBooks::all() as $book) {
            $this->book(...$book);
        }
    }

    /** Borra la demo anterior, en el orden que piden las claves foráneas */
    private function clear(): void
    {
        $users = User::where('email', 'like', '%@'.self::DOMAIN)->pluck('id');
        $books = Book::withTrashed()->whereIn('registered_by', $users)->pluck('id');
        $works = Book::withTrashed()->whereIn('id', $books)->pluck('work_id');

        JournalEntry::withTrashed()->whereIn('book_id', $books)->forceDelete();
        Book::withTrashed()->whereIn('id', $books)->forceDelete();
        Work::withTrashed()->whereIn('id', $works)->whereDoesntHave('books')->forceDelete();
        User::whereIn('id', $users)->delete();
    }

    private function user(string $name): User
    {
        return User::forceCreate([
            'username' => 'demo_'.$name,
            'email' => $name.'@'.self::DOMAIN,
            'email_verified_at' => now(),
            'password' => Hash::make(self::PASSWORD),
            'bio' => 'Miembro de la demo: una persona inventada.',
            'created_at' => now()->subMonths(4),
        ]);
    }

    private function zone(User $user, string $place): void
    {
        $user->homeZone()->create([
            'kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
            'location' => $this->point($place), 'radius_m' => 2500, 'is_active' => true,
        ]);
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $work  [título, autor, idioma]
     * @param  list<array<string, mixed>>  $steps  lo que le pasó, en orden (DemoBooks)
     */
    private function book(array $work, string $owner, int $registeredDaysAgo, array $steps, BookStatus $status, ?string $holder): void
    {
        $registered = $this->at($registeredDaysAgo, 11);
        $book = Book::forceCreate([
            'zbid' => $this->zbids->generate(Book::zbidTaken(...))->value,
            'work_id' => Work::firstOrCreate(['title' => $work[0], 'author' => $work[1], 'isbn' => null], ['language' => $work[2]])->id,
            'registered_by' => $this->users[$owner]->id,
            'current_holder_id' => $holder === null ? null : $this->users[$holder]->id,
            'status' => $status,
            'condition' => BookCondition::Good,
            'created_at' => $registered,
        ]);
        $book->journalEntries()->create(['user_id' => $this->users[$owner]->id, 'type' => JournalEntryType::Registered, 'created_at' => $registered]);
        foreach ($steps as $step) {
            $book->journalEntries()->create($this->entry($step));
        }
    }

    /**
     * @param  array<string, mixed>  $step  type, by (usuario o null si es invitado), days, hour, place, kind, body
     * @return array<string, mixed>
     */
    private function entry(array $step): array
    {
        $place = $step['place'] ?? null;

        return [
            'type' => $step['type'],
            'user_id' => isset($step['by']) ? $this->users[$step['by']]->id : null,
            'by_guest' => ! isset($step['by']),
            'body' => $step['body'] ?? null,
            'place_name' => $place === null ? null : self::PLACES[$place][0],
            'location' => $place === null ? null : $this->point($place),
            'location_kind' => $place === null ? null : ($step['kind'] ?? LocationKind::Point),
            'created_at' => $this->at($step['days'], $step['hour']),
        ];
    }

    private function point(string $place): Point
    {
        return Point::makeGeodetic(self::PLACES[$place][1], self::PLACES[$place][2]);
    }

    private function at(int $daysAgo, int $hour): Carbon
    {
        return now()->subDays($daysAgo)->setTime($hour, 17);
    }
}
