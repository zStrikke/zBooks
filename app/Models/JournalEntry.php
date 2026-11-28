<?php

namespace App\Models;

use App\Enums\JournalEntryType;
use App\Enums\LocationKind;
use App\Privacy\PublicMoment;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Gate;

/**
 * Entrada del diario de un ejemplar. Cada cambio de estado deja una (diagrama 03).
 * Quién la escribió nunca se muestra en público (ADR-0010). El sitio es de la
 * entrada, no del libro (ADR-0018): es la última ubicación registrada.
 *
 * @property int $book_id
 * @property int|null $user_id
 * @property JournalEntryType $type
 * @property string|null $body Al liberar, la pista para encontrarlo
 * @property string|null $place_name
 * @property Point|null $location
 * @property LocationKind|null $location_kind
 */
class JournalEntry extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    /** Cuándo pasó, como se puede enseñar en público: fecha y franja (ADR-0010) */
    public function moment(): PublicMoment
    {
        return PublicMoment::of($this->created_at ?? now());
    }

    /** Quién la escribió, como lo puede ver $viewer: «Tú» o «Un usuario» (ADR-0010) */
    public function authorFor(?User $viewer): string
    {
        return Gate::forUser($viewer)->allows('viewAuthor', $this) ? __('You') : __('A member');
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
            'location' => Point::class,
            'location_kind' => LocationKind::class,
        ];
    }
}
