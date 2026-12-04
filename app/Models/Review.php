<?php

namespace App\Models;

use App\Models\Concerns\HasLikes;
use App\Models\Concerns\HasPhoto;
use App\Models\Concerns\HasReports;
use App\Models\Contracts\Likeable;
use App\Models\Contracts\Reportable;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Reseña de un ejemplar (#221). Opinión del ejemplar encontrado, no de la obra:
 * se escribe mientras está en tu estantería. En público va firmada «un lector»
 * y con el mes, nunca con el nombre ni la hora (ADR-0010).
 *
 * @property int $book_id
 * @property int|null $user_id
 * @property int $rating De 1 a 5
 * @property string $body
 * @property string|null $photo Ruta de la foto en PHOTO_DISK (#226, HasPhoto)
 * @property Carbon $created_at
 * @property Carbon|null $deleted_at Borrada por su autor: queda el aviso y se conserva para moderar
 * @property Carbon|null $hidden_at Oculta por reportes o por un moderador (#223)
 */
class Review extends Model implements Likeable, Reportable
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory, HasLikes, HasPhoto, HasReports, SoftDeletes;

    public const BODY_MIN = 30;

    public const BODY_MAX = 2000;

    /** Minutos que tiene el autor para corregirla */
    public const EDIT_MINUTES = 5;

    protected $guarded = ['id'];

    /** La reseña (sin borrar) que $user escribió de $book */
    public static function ownOf(User $user, Book $book): ?self
    {
        return $book->reviews()->where('user_id', $user->id)->first();
    }

    public function isBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }

    /** ¿Aún está en los minutos para corregirla? */
    public function isEditable(): bool
    {
        return ! $this->trashed() && $this->created_at->gt(now()->subMinutes(self::EDIT_MINUTES));
    }

    /** Minutos que le quedan para corregirla (redondeando hacia arriba) */
    public function minutesLeftToEdit(): int
    {
        $seconds = now()->diffInSeconds($this->created_at->addMinutes(self::EDIT_MINUTES), false);

        return max(0, (int) ceil($seconds / 60));
    }

    /** Cuánto hace, para su autor: «ahora mismo» el primer minuto y luego «hace 3 min» */
    public function ageForAuthor(): string
    {
        return $this->created_at->gt(now()->subMinute())
            ? __('just now')
            : $this->created_at->diffForHumans(short: true);
    }

    public function reportRouteKey(): int
    {
        return $this->id;
    }

    public function reportRouteType(): string
    {
        return 'review';
    }

    public function reportAuthorId(): ?int
    {
        return $this->user_id;
    }

    /** «Me ha servido» (#271): mientras se ve, ni borrada ni oculta */
    public function isLikeable(): bool
    {
        return ! $this->trashed() && ! $this->isHidden();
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
     * La dirección de su foto. Cambia con la foto (#249): PhotoController deja que el
     * navegador la guarde unos minutos y, al corregirla, no debe enseñar la anterior.
     */
    public function photoUrl(): string
    {
        return route('reviews.photo', ['review' => $this, 'v' => hash('xxh3', (string) $this->photo)]);
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }
}
