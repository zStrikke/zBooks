<?php

namespace Database\Seeders;

use App\Actions\Likes\ToggleLike;
use App\Actions\Moderation\ReportBookDetails;
use App\Actions\Moderation\ReportContent;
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
use App\Events\ReviewPublished;
use App\Models\Book;
use App\Models\DetailsReport;
use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use App\Models\Work;
use Clickbar\Magellan\Data\Geometries\Point;
use Closure;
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
 *
 * Para enseñar la v0.8.0 (#360): género (niveles e insignias en femenino), ISBN y
 * portadas (DemoCovers), y reseñas, likes y reportes (DemoReviews), en el mismo orden.
 */
class DemoSeeder extends Seeder
{
    /** Dominio reservado para pruebas (RFC 2606): ningún email llega a nadie */
    public const DOMAIN = 'demo.zbooks.test';

    public const PASSWORD = 'demo-zbooks';

    /** Quién enseña cada caso: lo lista `zbooks:demo` */
    public const GUIDE = [
        'demo_ana' => '«Libros cerca» con zona normal (Gràcia, 2,5 km): muchos libros, unos justo dentro y otros justo fuera. En su estantería, «El nombre del viento», con el sello «Capturado por ti», y dos sin liberar. Lectora: el nivel más bajo.',
        'demo_carla' => '«Libros cerca» con zona pequeña (500 m, plaça de la Virreina): cinco libros, entre ellos «La isla del tesoro», que volvió a donde salió. Tiene «Rayuela», que acaba en una parada sin sitio.',
        'demo_jordi' => '«Libros cerca» con zona grande (10 km, plaça de Catalunya): casi toda la ciudad. Su reseña de «Cien años de soledad» tiene dos reportes por datos personales: en el panel, sin ocultarla.',
        'demo_pau' => '«Libros cerca» en Poblenou (2 km).',
        'demo_marcos' => '«Libros cerca» con la zona apagada. «Prefiero no decirlo»: niveles e insignias en masculino. Su reseña de «La sombra del viento» es la de más likes.',
        'demo_lucia' => '«Libros cerca» sin zona. En «De viaje», «La sombra del viento»: el viaje de la maqueta, hasta Perpiñán.',
        'demo_laia' => 'En «De viaje», «La vuelta al mundo en 80 días»: hasta París.',
        'demo_sergi' => 'En «De viaje», «El nombre de la rosa»: tres paradas sin sitio seguidas.',
        'demo_laura' => 'En «De viaje», «Los pilares de la Tierra»: paradas de solo la ciudad seguidas, ahora en manos de un lector. Liberadora: el perfil con más puntos, con tres reseñas. Reporta un error en los datos de «Platero y yo», pendiente en el panel.',
        'demo_oriol' => 'En «De viaje», «Demian»: empieza por una parada sin sitio.',
    ];

    /** Niveles e insignias en femenino, en masculino y en «Prefiero no decirlo» (#281) */
    private const GENDER = [
        'ana' => Gender::Female, 'carla' => Gender::Female, 'lucia' => Gender::Female, 'laia' => Gender::Female, 'laura' => Gender::Female,
        'jordi' => Gender::Male, 'pau' => Gender::Male, 'sergi' => Gender::Male, 'oriol' => Gender::Male, 'marcos' => Gender::Unspecified,
    ];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Book> por título */
    private array $books = [];

    /** @var list<array{at: Carbon, do: Closure(): mixed}> lo que pasó, de todos los libros */
    private array $history = [];

    public function __construct(
        private ZbidGenerator $zbids,
        private ToggleLike $likes,
        private ReportContent $reports,
        private ReportBookDetails $detailsReports,
    ) {}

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
        foreach (DemoReviews::reviews() as [$title, $by, $daysAgo, $hour, $rating, $body, $likedBy]) {
            $this->review($title, $by, $this->at($daysAgo, $hour), $rating, $body, $likedBy);
        }
        $this->reports();
        $this->replay();
    }

    private function user(string $username): User
    {
        return User::forceCreate([
            'username' => $username,
            'email' => substr($username, 5).'@'.self::DOMAIN,
            'email_verified_at' => now(),
            'password' => Hash::make(self::PASSWORD),
            'gender' => self::GENDER[substr($username, 5)],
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
            'work_id' => $this->work($title, $author)->id,
            'registered_by' => $this->users[$owner]->id,
            'condition' => BookCondition::Good,
            'created_at' => $registered,
            ...$this->state($owner, $steps),
        ]);
        $this->books[$title] = $book;
        $this->journal($book, $registered, ['user_id' => $this->users[$owner]->id, 'type' => JournalEntryType::Registered]);
        foreach ($steps as $step) {
            $this->journal($book, $this->at($step['days'], $step['hour']), $this->entry($step));
        }
    }

    /**
     * Con ISBN, la obra que ya lo tenga, como al registrar: sin `--fresh` puede haber
     * una, y el ISBN es único. Sin ISBN, la de ese título y autor registrada a mano.
     */
    private function work(string $title, string $author): Work
    {
        $covers = DemoCovers::for($title);
        $key = $covers['isbn'] === null ? ['title' => $title, 'author' => $author, 'isbn' => null] : ['isbn' => $covers['isbn']];

        return Work::firstOrCreate($key, ['title' => $title, 'author' => $author, 'language' => 'es', ...$covers]);
    }

    /** @param  array<string, mixed>  $entry */
    private function journal(Book $book, Carbon $at, array $entry): void
    {
        $this->history[] = ['at' => $at, 'do' => fn () => $this->happen($book->journalEntries()->forceCreate([...$entry, 'created_at' => $at]))];
    }

    /**
     * Why this way: la reseña se crea a mano, con su evento, y no con ReviewBook: la
     * Action mira el estado de ahora del libro, y en la demo ya es el del final.
     * La regla (que lo tenga en su estantería) se comprueba con el diario de ese día.
     * Los likes sí pasan por ToggleLike.
     *
     * @param  list<string>  $likedBy
     */
    private function review(string $title, string $by, Carbon $at, int $rating, string $body, array $likedBy): void
    {
        $book = $this->books[$title];
        $this->history[] = ['at' => $at, 'do' => function () use ($book, $title, $by, $rating, $body): void {
            if ($this->holder($book) !== $this->users[$by]->id) {
                throw new LogicException("En la demo, demo_{$by} reseña «{$title}» sin tenerlo en su estantería.");
            }
            ReviewPublished::dispatch($book->reviews()->forceCreate(['user_id' => $this->users[$by]->id, 'rating' => $rating, 'body' => $body]));
        }];
        foreach ($likedBy as $i => $name) {
            $this->history[] = ['at' => $at->copy()->addDays($i + 1), 'do' => fn () => $this->likes->set($this->users[$name], $this->reviewBy($book, $by), true)];
        }
    }

    /** Quién lo tenía en su estantería, según el último paso de su diario hasta ahora */
    private function holder(Book $book): ?int
    {
        $last = $book->journalEntries()->reorder()->latest('created_at')->latest('id')->firstOrFail();

        return $last->type === JournalEntryType::Released ? null : $last->user_id;
    }

    private function reviewBy(Book $book, string $by): Review
    {
        return $book->reviews()->where('user_id', $this->users[$by]->id)->firstOrFail();
    }

    /** Reportes de una reseña y de datos erróneos, por las mismas Actions que la web */
    private function reports(): void
    {
        foreach (DemoReviews::reports() as [$title, $author, $by, $reason, $daysAgo]) {
            $this->history[] = ['at' => $this->at($daysAgo, 12), 'do' => fn () => $this->reports->report($this->users[$by], $this->reviewBy($this->books[$title], $author), $reason)];
        }
        foreach (DemoReviews::detailsReports() as [$title, $by, $daysAgo, $body, $reviewed]) {
            $this->history[] = ['at' => $this->at($daysAgo, 12), 'do' => fn () => $this->detailsReports->report($this->users[$by], $this->books[$title], $body)];
            if ($reviewed !== null) {
                $this->history[] = ['at' => $this->at($reviewed, 10), 'do' => fn () => DetailsReport::where('book_id', $this->books[$title]->id)->update(['resolved_at' => now()])];
            }
        }
    }

    /**
     * Cada paso, en orden de fecha y con el reloj en ella (una entrada del diario, una
     * reseña, un like o un reporte), en una transacción propia para que sus eventos
     * salgan al confirmarla. La cola
     * es síncrona (`zbooks:demo`): los puntos y las insignias están al acabar.
     */
    private function replay(): void
    {
        usort($this->history, fn (array $a, array $b) => $a['at'] <=> $b['at']);
        try {
            foreach ($this->history as ['at' => $at, 'do' => $do]) {
                Carbon::setTestNow($at);
                DB::transaction($do);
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
