<?php

namespace App\Models;

use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Models\Concerns\HasLikes;
use App\Models\Concerns\HasPhoto;
use App\Models\Concerns\HasReports;
use App\Models\Contracts\Likeable;
use App\Models\Contracts\Reportable;
use App\Privacy\PublicMoment;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Entrada del diario de un ejemplar. Cada cambio de estado deja una (diagrama 03).
 * Quién la escribió nunca se muestra en público (ADR-0010). El sitio es de la
 * entrada, no del libro (ADR-0018): es la última ubicación registrada.
 *
 * @property int $book_id
 * @property int|null $user_id
 * @property bool $by_guest La escribió alguien sin cuenta (#131)
 * @property string|null $claim_token_hash Para reclamarla con el enlace del email (#132)
 * @property Carbon|null $claim_expires_at
 * @property JournalEntryType $type
 * @property string|null $body Al liberar, la pista para encontrarlo; al capturar, el comentario. Se puede reportar (#223)
 * @property string|null $photo Al liberar, del sitio; al capturar, dónde lo encontró (#217, HasPhoto)
 * @property string|null $place_name
 * @property Point|null $location
 * @property LocationKind|null $location_kind
 * @property-read Book $book
 */
class JournalEntry extends Model implements Likeable, Reportable
{
    use HasLikes, HasPhoto, HasReports, SoftDeletes;

    /**
     * Lo que se puede asignar en masa (#320). Fuera, a propósito: el enlace para reclamar
     * (`claim_token_hash`, `claim_expires_at`), que escriben ClaimLinks y ClaimCapture con
     * forceFill(), y las columnas de moderación, que escribe HasReports.
     *
     * @var list<string>
     */
    protected $fillable = ['book_id', 'user_id', 'type', 'body', 'place_name', 'location', 'location_kind', 'by_guest', 'photo'];

    /** El token para reclamarla nunca sale del servidor */
    protected $hidden = ['claim_token_hash'];

    /**
     * Cuándo pasó, como se puede enseñar en público: fecha y franja (ADR-0010). La
     * marca «Perdido» (#225) la deja la tarea de cada noche: solo la fecha.
     */
    public function moment(): PublicMoment
    {
        $moment = PublicMoment::of($this->created_at ?? now());

        return $this->type === JournalEntryType::Lost ? $moment->withoutPeriod() : $moment;
    }

    /** Cómo se presenta su foto (#217): dónde lo dejaron o dónde lo encontraron, y cuándo */
    public function photoTitle(): string
    {
        $where = $this->type === JournalEntryType::Released ? __('Where they left it') : __('Where they found it');

        return $where.' · '.$this->moment()->label();
    }

    /** Quién la escribió, como lo puede ver $viewer: «Tú», «Un usuario» o «Un invitado» (ADR-0010) */
    public function authorFor(?User $viewer): string
    {
        if ($this->by_guest) {
            return __('A guest');
        }

        return Gate::forUser($viewer)->allows('viewAuthor', $this) ? __('You') : __('A member');
    }

    public function reportRouteKey(): int
    {
        return $this->id;
    }

    public function reportRouteType(): string
    {
        return 'entry';
    }

    public function reportAuthorId(): ?int
    {
        return $this->user_id;
    }

    /** 👍 (#271): un comentario que se ve; una entrada sin texto no tiene qué marcar */
    public function isLikeable(): bool
    {
        return filled($this->body) && ! $this->trashed() && ! $this->isHidden();
    }

    public function reportedText(): ?string
    {
        return $this->body;
    }

    /** También si el libro se borró antes de enviar el aviso (en cola) */
    public function reportedBook(): Book
    {
        return $this->book()->withTrashed()->firstOrFail();
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => JournalEntryType::class,
            'by_guest' => 'boolean',
            'claim_expires_at' => 'datetime',
            'location' => Point::class,
            'location_kind' => LocationKind::class,
        ];
    }
}
