<?php

namespace App\Models;

use App\Books\Zbid;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Concerns\HasEditWindow;
use App\Models\Concerns\HasReports;
use App\Models\Contracts\Reportable;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ejemplar: una copia física con su ZBID (#108, ADR-0015). Nunca se borra de
 * verdad, para que su código no vuelva a quedar libre.
 *
 * @property string $zbid Sin guion; para mostrarlo, code()->formatted()
 * @property string $public_id ULID de la ficha pública (#230, ADR-0022): sin relación con el ZBID
 * @property int $work_id
 * @property int|null $registered_by
 * @property int|null $current_holder_id
 * @property BookStatus $status
 * @property BookCondition|null $condition
 * @property string|null $note Pública: la ve quien lo encuentre, sin nombre. Se puede reportar (#223)
 * @property int|null $note_author_id Quien escribió la nota: quien lo registró (la corrige en los EDIT_MINUTES, #291). Antes de ADR-0024, también quien lo tenía si la reescribía
 * @property-read Work $work
 */
class Book extends Model implements Reportable
{
    use HasEditWindow;

    /** @use HasFactory<BookFactory> */
    use HasFactory;

    use HasReports;
    use HasUlids;
    use SoftDeletes;

    public const NOTE_MAX = 280;

    /** Minutos que tiene quien lo registró para corregir sus datos (#291) */
    public const EDIT_MINUTES = 5;

    /** Búsquedas y fichas por minuto e IP: los ZBID no se pueden ir probando (ADR-0015) */
    public const SEARCH_ATTEMPTS_PER_MINUTE = 30;

    /** Limitador de la ficha pública (#230): el mismo número, con su propio contador */
    public const PUBLIC_PAGE_LIMITER = 'public-book';

    /**
     * Lo que se puede asignar en masa (#320). Fuera, a propósito: `status` y
     * `current_holder_id` (quién lo tiene y en qué punto del ciclo está) los cambian las
     * Actions con forceFill(), para que no se cuelen por descuido desde un formulario; y
     * las columnas de moderación, que escribe HasReports.
     *
     * @var list<string>
     */
    protected $fillable = ['zbid', 'work_id', 'registered_by', 'condition', 'note', 'note_author_id'];

    /** Lo que se reporta de un ejemplar es su nota, por su public_id (#223, ADR-0022) */
    public function reportRouteKey(): string
    {
        return $this->public_id;
    }

    public function reportRouteType(): string
    {
        return 'note';
    }

    /** La nota la puede reescribir quien lo tiene: su autor no es siempre quien lo registró */
    public function reportAuthorId(): ?int
    {
        return $this->note_author_id;
    }

    public function reportedText(): ?string
    {
        return $this->note;
    }

    public function reportedBook(): Book
    {
        return $this;
    }

    protected function moderationPrefix(): string
    {
        return 'note_';
    }

    /**
     * El ULID se genera solo al crear el ejemplar; la clave primaria sigue siendo el id
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    /** Un ZBID está ocupado aunque su ejemplar esté borrado: nunca se reutiliza (ADR-0015) */
    public static function zbidTaken(string $zbid): bool
    {
        return self::withTrashed()->where('zbid', $zbid)->exists();
    }

    public function code(): Zbid
    {
        return new Zbid($this->zbid);
    }

    /**
     * Su obra, también si se borró (#340): el ejemplar sigue siendo esa edición, y sin
     * withTrashed() $book->work sería null y su ficha daría un 500.
     *
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_holder_id');
    }

    /**
     * @return HasMany<JournalEntry, $this>
     */
    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    /**
     * Lectores (#270): cada persona distinta con cuenta que lo ha capturado. No cuenta
     * quien lo registró, ni un invitado hasta que reclama su captura.
     */
    public function readersCount(): int
    {
        return $this->journalEntries()
            ->where('type', JournalEntryType::Caught)
            ->whereNotNull('user_id')
            ->when($this->registered_by !== null, fn ($q) => $q->where('user_id', '!=', $this->registered_by))
            ->distinct()
            ->count('user_id');
    }

    /**
     * Reseñas del ejemplar (#221).
     *
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * La última entrada del diario: qué fue lo último que pasó (Mis libros, #129).
     *
     * @return HasOne<JournalEntry, $this>
     */
    public function latestEntry(): HasOne
    {
        return $this->hasOne(JournalEntry::class)->latestOfMany();
    }

    /**
     * La última captura (#294): en Mis libros, dónde y cuándo lo capturaste. Quien lo tiene
     * tras capturarlo es siempre el autor de la última, porque capturar cambia de manos.
     *
     * @return HasOne<JournalEntry, $this>
     */
    public function latestCatch(): HasOne
    {
        return $this->hasOne(JournalEntry::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('type', JournalEntryType::Caught),
        );
    }

    /**
     * Si $user lo tiene en su estantería. Un libro retirado sigue siendo de su
     * poseedor (para volver a liberarlo), pero ya no está en su estantería (#224).
     */
    public function isOnShelfOf(User $user): bool
    {
        return $this->current_holder_id === $user->id && $this->status !== BookStatus::Archived;
    }

    /**
     * Lo capturó y lo tiene, sin haberlo registrado (#294): el sello «Capturado por ti» de
     * Mis libros. Sale de su estantería al liberarlo; los que registró se quedan siempre.
     */
    public function isCaughtBy(User $user): bool
    {
        return $this->registered_by !== $user->id && $this->isOnShelfOf($user);
    }

    /**
     * Corregir sus datos (#291, ADR-0024): solo quien lo registró y en los EDIT_MINUTES
     * siguientes, lo tenga o no. Con ISBN, de los datos solo la nota (UpdateBook).
     */
    public function isCorrectableBy(User $user): bool
    {
        return $this->registered_by === $user->id && $this->isWithinEditWindow();
    }

    /**
     * Retirarlo (#224): solo quien lo registró y con el libro en su estantería; no
     * puede retirar uno que tiene otra persona.
     */
    public function isRetirableBy(User $user): bool
    {
        return $this->registered_by === $user->id && $this->isOnShelfOf($user);
    }

    /**
     * Dónde está, para la ficha (#129, ADR-0018): la última entrada con sitio, solo
     * si el libro está liberado o en manos de un lector. En la estantería de un
     * usuario no se dice dónde estuvo: llevaría hasta él.
     */
    public function whereabouts(): ?JournalEntry
    {
        if (! in_array($this->status, [BookStatus::Released, BookStatus::Caught], true)) {
            return null;
        }

        return $this->journalEntries()->whereNotNull('location')->latest('id')->first();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookStatus::class,
            'condition' => BookCondition::class,
        ];
    }
}
