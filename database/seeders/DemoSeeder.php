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
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Demo en Barcelona (#34, #191): personas ficticias, libros reales (título y autor)
 * y viajes por la ciudad y fuera de ella, con todas las variantes del mapa. La usa
 * `zbooks:demo`, nunca `db:seed`. Lo de la demo se reconoce por el dominio del
 * email y se rehace entero. Sin azar: sale igual cada vez.
 */
class DemoSeeder extends Seeder
{
    /** Dominio reservado para pruebas (RFC 2606): ningún email llega a nadie */
    public const DOMAIN = 'demo.zbooks.test';

    public const PASSWORD = 'demo-zbooks';

    /** Quién enseña cada caso: lo lista `zbooks:demo` */
    public const GUIDE = [
        'demo_ana' => '«Libros cerca» con zona normal (Gràcia, 2,5 km): muchos libros, unos justo dentro y otros justo fuera. En su estantería, uno que acaba en una ciudad y dos sin liberar.',
        'demo_carla' => '«Libros cerca» con zona pequeña (500 m, plaça de la Virreina): cinco libros, entre ellos «La isla del tesoro», que volvió a donde salió. Tiene «Rayuela», que acaba en una parada sin sitio.',
        'demo_jordi' => '«Libros cerca» con zona grande (10 km, plaça de Catalunya): casi toda la ciudad.',
        'demo_pau' => '«Libros cerca» en Poblenou (2 km).',
        'demo_marcos' => '«Libros cerca» con la zona apagada.',
        'demo_lucia' => '«Libros cerca» sin zona. En «De viaje», «La sombra del viento»: el viaje de la maqueta, hasta Perpiñán.',
        'demo_laia' => 'En «De viaje», «La vuelta al mundo en 80 días»: hasta París.',
        'demo_sergi' => 'En «De viaje», «El nombre de la rosa»: tres paradas sin sitio seguidas.',
        'demo_nuria' => 'En «De viaje», «Los pilares de la Tierra»: paradas de solo la ciudad seguidas, ahora en manos de un lector.',
        'demo_oriol' => 'En «De viaje», «Demian»: empieza por una parada sin sitio.',
    ];

    /** @var array<string, User> */
    private array $users = [];

    public function __construct(private ZbidGenerator $zbids) {}

    public function run(): void
    {
        $this->clear();
        foreach (array_keys(self::GUIDE) as $username) {
            $this->users[substr($username, 5)] = $this->user($username);
        }
        foreach (DemoPlaces::ZONES as $name => [$place, $radius, $active]) {
            $this->zone($this->users[$name], $place, $radius, $active);
        }
        foreach (DemoBooks::all() as [$title, $author, $owner, $daysAgo, $steps]) {
            $this->book($title, $author, $owner, $daysAgo, $steps);
        }
    }

    /** Borra la demo anterior, en el orden que piden las claves foráneas */
    /**
     * Los reportes de los contenidos de la demo (#245): son polimórficos y no tienen clave
     * foránea, así que no se borran solos con su reseña, su comentario o su libro
     *
     * @param  array<class-string<Model>, Collection<int, int>>  $contents
     */
    private static function deleteReports(array $contents): void
    {
        Report::query()->where(function (Builder $query) use ($contents): void {
            foreach ($contents as $class => $ids) {
                $query->orWhere(fn (Builder $one) => $one->where('reportable_type', (new $class)->getMorphClass())->whereIn('reportable_id', $ids));
            }
        })->delete();
    }

    private function clear(): void
    {
        $users = User::where('email', 'like', '%@'.self::DOMAIN)->pluck('id');
        $books = Book::withTrashed()->whereIn('registered_by', $users)->pluck('id');
        $works = Book::withTrashed()->whereIn('id', $books)->pluck('work_id');

        $entries = JournalEntry::withTrashed()->whereIn('book_id', $books)->pluck('id');
        $reviews = Review::withTrashed()->whereIn('book_id', $books)->pluck('id');

        self::deleteReports([Review::class => $reviews, JournalEntry::class => $entries, Book::class => $books]);
        Review::withTrashed()->whereIn('id', $reviews)->forceDelete();
        JournalEntry::withTrashed()->whereIn('id', $entries)->forceDelete();
        Book::withTrashed()->whereIn('id', $books)->forceDelete();
        Work::withTrashed()->whereIn('id', $works)->whereDoesntHave('books')->forceDelete();
        User::whereIn('id', $users)->delete();
    }

    private function user(string $username): User
    {
        return User::forceCreate([
            'username' => $username,
            'email' => substr($username, 5).'@'.self::DOMAIN,
            'email_verified_at' => now(),
            'password' => Hash::make(self::PASSWORD),
            'bio' => 'Miembro de la demo: una persona inventada.',
            'created_at' => now()->subMonths(5),
        ]);
    }

    private function zone(User $user, string $place, int $radius, bool $active): void
    {
        $user->homeZone()->create([
            'kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
            'location' => $this->point($place), 'radius_m' => $radius, 'is_active' => $active,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $steps  lo que le pasó, en orden (DemoBooks)
     */
    private function book(string $title, string $author, string $owner, int $daysAgo, array $steps): void
    {
        $registered = $this->at($daysAgo, 11);
        $book = Book::forceCreate([
            'zbid' => $this->zbids->generate(Book::zbidTaken(...))->value,
            'work_id' => Work::firstOrCreate(['title' => $title, 'author' => $author, 'isbn' => null], ['language' => 'es'])->id,
            'registered_by' => $this->users[$owner]->id,
            'condition' => BookCondition::Good,
            'created_at' => $registered,
            ...$this->state($owner, $steps),
        ]);
        $book->journalEntries()->create(['user_id' => $this->users[$owner]->id, 'type' => JournalEntryType::Registered, 'created_at' => $registered]);
        foreach ($steps as $step) {
            $book->journalEntries()->create($this->entry($step));
        }
    }

    /**
     * El estado sale del último paso: liberado, en la estantería de quien lo capturó
     * o, si fue un invitado, en manos de un lector. Sin pasos, en la de quien lo registró.
     *
     * @param  list<array<string, mixed>>  $steps
     * @return array{status: BookStatus, current_holder_id: int|null}
     */
    private function state(string $owner, array $steps): array
    {
        $last = $steps === [] ? ['type' => JournalEntryType::Caught, 'by' => $owner] : $steps[array_key_last($steps)];

        return match (true) {
            $last['type'] === JournalEntryType::Released => ['status' => BookStatus::Released, 'current_holder_id' => null],
            $last['by'] === null => ['status' => BookStatus::Caught, 'current_holder_id' => null],
            default => ['status' => BookStatus::OnShelf, 'current_holder_id' => $this->users[$last['by']]->id],
        };
    }

    /**
     * @param  array<string, mixed>  $step  type, by (null si es un invitado), days, hour, place, kind, body
     * @return array<string, mixed>
     */
    private function entry(array $step): array
    {
        $place = $step['place'] ?? null;

        return [
            'type' => $step['type'],
            'user_id' => $step['by'] === null ? null : $this->users[$step['by']]->id,
            'by_guest' => $step['by'] === null,
            'body' => $step['body'] ?? null,
            'place_name' => $place === null ? null : DemoPlaces::ALL[$place][0],
            'location' => $place === null ? null : $this->point($place),
            'location_kind' => $place === null ? null : ($step['kind'] ?? LocationKind::Point),
            'created_at' => $this->at($step['days'], $step['hour']),
        ];
    }

    private function point(string $place): Point
    {
        return Point::makeGeodetic(DemoPlaces::ALL[$place][1], DemoPlaces::ALL[$place][2]);
    }

    private function at(int $daysAgo, int $hour): Carbon
    {
        return now()->subDays($daysAgo)->setTime($hour, 17);
    }
}
