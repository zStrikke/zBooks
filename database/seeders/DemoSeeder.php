<?php

namespace Database\Seeders;

use App\Books\ZbidGenerator;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Enums\Gender;
use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Events\BookCaught;
use App\Events\BookRegistered;
use App\Events\BookReleased;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

/**
 * Demo en Barcelona (#34, #191): personas ficticias, libros reales (título y autor)
 * y viajes por la ciudad y fuera de ella, con todas las variantes del mapa. La usa
 * `zbooks:demo`, nunca `db:seed`, sobre la base de datos recién vaciada. Sin azar:
 * sale igual cada vez.
 *
 * Puntos, niveles e insignias (#272): la historia de todos los libros se vive en orden,
 * con el reloj en la fecha de cada paso, lanzando sus eventos de dominio como la web.
 * Así salen de las mismas reglas, y cada insignia lleva el día en que se consiguió.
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
        'demo_sergi' => 'En «De viaje», «El nombre de la rosa»: tres paradas sin sitio seguidas. Su perfil es el de más puntos, con tres insignias.',
        'demo_nuria' => 'En «De viaje», «Los pilares de la Tierra»: paradas de solo la ciudad seguidas, ahora en manos de un lector.',
        'demo_oriol' => 'En «De viaje», «Demian»: empieza por una parada sin sitio.',
    ];

    /** @var array<string, User> */
    private array $users = [];

    /** @var list<array{at: Carbon, book: Book, entry: array<string, mixed>}> lo que pasó, de todos los libros */
    private array $history = [];

    public function __construct(private ZbidGenerator $zbids) {}

    public function run(): void
    {
        foreach (array_keys(self::GUIDE) as $username) {
            $this->users[substr($username, 5)] = $this->user($username);
        }
        foreach (DemoPlaces::ZONES as $name => [$place, $radius, $active]) {
            $this->zone($this->users[$name], $place, $radius, $active);
        }
        foreach (DemoBooks::all() as [$title, $author, $owner, $daysAgo, $steps]) {
            $this->book($title, $author, $owner, $daysAgo, $steps);
        }
        $this->replay();
    }

    private function user(string $username): User
    {
        return User::forceCreate([
            'username' => $username,
            'email' => substr($username, 5).'@'.self::DOMAIN,
            'email_verified_at' => now(),
            'password' => Hash::make(self::PASSWORD),
            'gender' => Gender::Unspecified,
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
        $this->history[] = ['at' => $registered, 'book' => $book, 'entry' => ['user_id' => $this->users[$owner]->id, 'type' => JournalEntryType::Registered]];
        foreach ($steps as $step) {
            $this->history[] = ['at' => $this->at($step['days'], $step['hour']), 'book' => $book, 'entry' => $this->entry($step)];
        }
    }

    /**
     * Cada paso, en orden de fecha y con el reloj en ella: su entrada del diario y su
     * evento, en una transacción propia para que el evento salga al confirmarla. La cola
     * es síncrona (`zbooks:demo`): los puntos y las insignias están al acabar.
     */
    private function replay(): void
    {
        usort($this->history, fn (array $a, array $b) => $a['at'] <=> $b['at']);
        try {
            foreach ($this->history as ['at' => $at, 'book' => $book, 'entry' => $entry]) {
                Carbon::setTestNow($at);
                DB::transaction(fn () => $this->happen($book->journalEntries()->forceCreate([...$entry, 'created_at' => $at])));
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /** El evento de cada paso; uno que la web no lanza (perdido, retirado) rompe la demo */
    private function happen(JournalEntry $entry): void
    {
        match ($entry->type) {
            JournalEntryType::Registered => BookRegistered::dispatch($entry->book),
            JournalEntryType::Released => BookReleased::dispatch($entry),
            JournalEntryType::Caught => BookCaught::dispatch($entry),
            default => throw new LogicException("La demo no sabe lanzar un paso «{$entry->type->value}»."),
        };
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
