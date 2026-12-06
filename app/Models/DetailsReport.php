<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un error en los datos de un libro (#291, H2): el título, el autor o el idioma, con
 * lo que está mal en `body`. Uno por persona y ejemplar. Quién reporta solo lo ven los
 * moderadores. No oculta nada: el moderador lo revisa y lo marca como revisado.
 *
 * Why this way: no va en `reports` (ADR-0021) porque allí todo gira en torno a ocultar
 * un contenido al llegar al umbral y avisar a su autor; esto es un aviso con texto.
 *
 * @property int $book_id
 * @property int|null $user_id
 * @property string $body
 * @property Carbon|null $resolved_at
 */
class DetailsReport extends Model
{
    public const BODY_MAX = 500;

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    /**
     * Quién reportó: solo lo ven los moderadores
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Los que esperan a un moderador
     *
     * @param  Builder<self>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /** ¿$user tiene reportado este ejemplar, a la espera de un moderador? */
    public static function pendingBy(?User $user, Book $book): bool
    {
        return $user !== null && self::query()->pending()->where('book_id', $book->id)->where('user_id', $user->id)->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }
}
