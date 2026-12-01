<?php

namespace App\Models;

use App\Books\Zbid;
use App\Enums\BookCondition;
use App\Enums\BookStatus;
use Database\Factories\BookFactory;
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
 * @property int $work_id
 * @property int|null $registered_by
 * @property int|null $current_holder_id
 * @property BookStatus $status
 * @property BookCondition|null $condition
 * @property string|null $note Pública: la ve quien lo encuentre, sin nombre
 * @property-read Work $work
 */
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    use SoftDeletes;

    public const NOTE_MAX = 280;

    /** Búsquedas y fichas por minuto e IP: los ZBID no se pueden ir probando (ADR-0015) */
    public const SEARCH_ATTEMPTS_PER_MINUTE = 30;

    protected $guarded = ['id'];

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
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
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
